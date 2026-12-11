<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Lease;
use App\Models\PaymentSubmission;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TenantPortalInvite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->withoutVite();
    }

    /** @return array{account: Account, tenant: Tenant, lease: Lease, user: User} */
    private function rental(string $name = 'Alpha'): array
    {
        $user = User::factory()->create();
        $account = Account::create(['name' => "$name LLC", 'slug' => str($name)->slug()]);
        $account->users()->attach($user);
        $property = $account->properties()->create(['name' => "$name Tower", 'type' => 'apartment_building']);
        $unit = $account->units()->create(['property_id' => $property->id, 'kind' => 'unit', 'code' => '101', 'annual_rent' => 60000]);
        $tenant = $account->tenants()->create(['name' => "$name Renter", 'phone' => '+971500000000', 'email' => strtolower($name).'@example.test']);
        $lease = $account->leases()->create([
            'unit_id' => $unit->id, 'tenant_id' => $tenant->id,
            'start_date' => today()->subMonths(2), 'end_date' => today()->addMonths(10),
            'annual_rent' => 60000, 'cheque_count' => 4, 'status' => 'active',
        ]);

        return compact('account', 'tenant', 'lease', 'user');
    }

    private function activate(Tenant $tenant): Tenant
    {
        $tenant->forceFill(['password' => 'secret-pass', 'portal_activated_at' => now()])->save();

        return $tenant;
    }

    public function test_invite_sets_password_and_signs_in(): void
    {
        $r = $this->rental();
        $token = $r['tenant']->issueInvite();

        $this->get("/portal/invite/$token")->assertOk()->assertSee($r['tenant']->email);
        $this->post("/portal/invite/$token", ['password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertRedirect('/portal');

        $this->assertAuthenticatedAs($r['tenant']->fresh(), 'tenant');
        $this->assertNotNull($r['tenant']->fresh()->portal_activated_at);
        $this->assertNull($r['tenant']->fresh()->invite_token);

        // The token is single use.
        auth('tenant')->logout();
        $this->get("/portal/invite/$token")->assertOk()->assertSee('This link has expired');
    }

    public function test_landlord_invite_action_emails_the_tenant(): void
    {
        Notification::fake();
        $r = $this->rental();
        $this->actingAs($r['user']);
        \Filament\Facades\Filament::setCurrentPanel('app');
        \Filament\Facades\Filament::setTenant($r['account']);

        \Livewire\Livewire::test(\App\Filament\Resources\Tenants\Pages\EditTenant::class, ['record' => $r['tenant']->getKey()])
            ->callAction('invite');

        Notification::assertSentTo($r['tenant'], TenantPortalInvite::class);
        $this->assertNotNull($r['tenant']->fresh()->invite_token);
    }

    public function test_login_requires_activated_portal(): void
    {
        $r = $this->rental();
        $r['tenant']->forceFill(['password' => 'secret-pass'])->save(); // password but never activated

        $this->post('/portal/login', ['email' => $r['tenant']->email, 'password' => 'secret-pass'])->assertSessionHasErrors('email');
        $this->assertGuest('tenant');

        $r['tenant']->forceFill(['portal_activated_at' => now()])->save();
        $this->post('/portal/login', ['email' => $r['tenant']->email, 'password' => 'secret-pass'])->assertRedirect('/portal');
        $this->assertAuthenticated('tenant');
    }

    public function test_guests_are_sent_to_portal_login_and_landlords_are_not_tenants(): void
    {
        $r = $this->rental();
        $this->get('/portal')->assertRedirect('/portal/login');

        $this->actingAs($r['user']); // landlord session does not open the tenant portal
        $this->get('/portal')->assertRedirect('/portal/login');
    }

    public function test_home_lists_bounced_cheque_then_calm_state_after_proof(): void
    {
        $r = $this->rental();
        $tenant = $this->activate($r['tenant']);
        $payment = $r['lease']->payments()->first();
        $payment->update(['cheque_number' => '555001']);
        $payment->markBounced('No funds');

        $this->actingAs($tenant, 'tenant')->get('/portal')->assertOk()
            ->assertSee('Needs you')->assertSee('Cheque 555001 bounced');

        $this->post("/portal/payments/{$payment->id}/proof", [
            'method' => 'transfer', 'amount' => '15000', 'paid_on' => today()->toDateString(), 'reference' => 'FT123',
            'file' => UploadedFile::fake()->image('transfer.jpg'),
        ])->assertRedirect('/portal');

        $sub = PaymentSubmission::firstOrFail();
        Storage::disk('local')->assertExists($sub->file_path);
        $this->assertSame('pending', $sub->status);
        $this->assertSame('bounced', $payment->fresh()->status, 'proof alone must not change the schedule');

        $this->get('/portal')->assertOk()->assertSee('Nothing needs you')->assertSee('1 being checked');
    }

    public function test_landlord_approval_clears_payment_and_rejection_reopens_it(): void
    {
        $r = $this->rental();
        $tenant = $this->activate($r['tenant']);
        [$first, $second] = $r['lease']->payments()->take(2)->get()->all();
        $first->markBounced();

        $approve = PaymentSubmission::create(['account_id' => $r['account']->id, 'rent_payment_id' => $first->id, 'tenant_id' => $tenant->id,
            'amount' => 15000, 'paid_on' => today(), 'method' => 'transfer', 'reference' => 'FT9', 'file_path' => 'x.jpg']);
        $approve->approve($r['user']);

        $this->assertSame('replaced', $first->fresh()->status);
        $new = $first->fresh()->replacedBy;
        $this->assertSame(['cleared', 'transfer'], [$new->status, $new->method]);
        $this->assertSame($new->id, $approve->fresh()->rent_payment_id);

        $reject = PaymentSubmission::create(['account_id' => $r['account']->id, 'rent_payment_id' => $second->id, 'tenant_id' => $tenant->id,
            'amount' => 10, 'paid_on' => today(), 'method' => 'transfer', 'file_path' => 'y.jpg']);
        $reject->reject($r['user'], 'Amount is wrong');

        $this->assertSame('pending', $second->fresh()->status);
        $second->update(['method' => 'transfer', 'due_date' => today()->subDay()]);
        $this->actingAs($tenant, 'tenant')->get('/portal')->assertSee('Your payment proof was not accepted')->assertSee('Amount is wrong');
    }

    public function test_tenant_cannot_touch_another_tenants_records(): void
    {
        $a = $this->rental('Alpha');
        $b = $this->rental('Bravo');
        $this->activate($a['tenant']);
        $otherPayment = $b['lease']->payments()->first();

        $this->actingAs($a['tenant'], 'tenant');
        $this->get("/portal/payments/{$otherPayment->id}/proof")->assertNotFound();
        $this->post("/portal/payments/{$otherPayment->id}/proof", [
            'method' => 'transfer', 'amount' => '1', 'paid_on' => today()->toDateString(), 'file' => UploadedFile::fake()->image('x.jpg'),
        ])->assertNotFound();
        $this->get("/portal/documents/lease/{$b['lease']->id}")->assertNotFound();
        $this->post('/portal/repairs', ['unit_id' => $b['lease']->unit_id, 'category' => 'ac', 'title' => 'x'])->assertSessionHasErrors('unit_id');
        $this->get('/portal/payments')->assertOk()->assertDontSee('Bravo');
        $this->assertSame(0, PaymentSubmission::count());
    }

    public function test_repair_with_photos_reaches_landlord(): void
    {
        $r = $this->rental();
        $tenant = $this->activate($r['tenant']);

        $this->actingAs($tenant, 'tenant')->post('/portal/repairs', [
            'unit_id' => $r['lease']->unit_id, 'category' => 'plumbing', 'title' => 'Tap leaking',
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertRedirect('/portal/repairs');

        $req = $r['account']->maintenanceRequests()->firstOrFail();
        $this->assertSame([$tenant->id, 2, 'open'], [$req->tenant_id, count($req->photos), $req->status]);
        $this->get('/portal/repairs')->assertSee('Tap leaking');
        $this->get('/portal/files/'.$req->photos[0])->assertOk();
    }

    public function test_pages_and_documents_render_in_english_and_arabic(): void
    {
        $r = $this->rental();
        $tenant = $this->activate($r['tenant']);
        $paid = $r['lease']->payments()->first();
        $paid->markCleared(today()->toDateString());
        $this->actingAs($tenant, 'tenant');

        foreach (['/portal', '/portal/payments', '/portal/repairs', '/portal/documents', "/portal/payments/{$r['lease']->payments()->skip(1)->first()->id}/proof",
            "/portal/documents/lease/{$r['lease']->id}", "/portal/documents/receipt/{$paid->id}"] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/locale/ar');
        $this->assertSame('ar', $tenant->fresh()->locale);
        $this->get('/portal')->assertOk()->assertSee('dir="rtl"', false)->assertSee('الدفعات');
    }
}
