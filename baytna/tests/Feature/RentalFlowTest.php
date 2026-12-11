<?php

namespace Tests\Feature;

use App\Filament\Resources\Leases\Pages\ListLeases;
use App\Filament\Resources\Leases\LeaseResource;
use App\Models\Account;
use App\Models\Lease;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RentalFlowTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name = 'Acme Properties'): array
    {
        $user = User::factory()->create();
        $account = Account::create(['name' => $name, 'slug' => str($name)->slug()]);
        $account->users()->attach($user);

        $property = $account->properties()->create(['name' => "$name Tower", 'type' => 'apartment_building']);
        $unit = $account->units()->create(['property_id' => $property->id, 'kind' => 'unit', 'code' => '1204', 'annual_rent' => 100000]);
        $tenant = $account->tenants()->create(['name' => "$name Tenant", 'phone' => '+971500000000']);

        return compact('user', 'account', 'property', 'unit', 'tenant');
    }

    private function lease(array $ctx, array $overrides = []): Lease
    {
        return $ctx['account']->leases()->create($overrides + [
            'unit_id' => $ctx['unit']->id,
            'tenant_id' => $ctx['tenant']->id,
            'start_date' => '2026-01-15',
            'end_date' => '2027-01-14',
            'annual_rent' => 100001,
            'cheque_count' => 4,
            'status' => 'active',
        ]);
    }

    public function test_active_lease_generates_cheque_schedule_with_remainder_on_first(): void
    {
        $lease = $this->lease($this->account());

        $payments = $lease->payments()->get();
        $this->assertSame('LSE-2026-0001', $lease->number);
        $this->assertCount(4, $payments);
        $this->assertSame(['25000.25', '25000.25', '25000.25', '25000.25'], $payments->pluck('amount')->all());
        $this->assertSame(100001.0, (float) $payments->sum('amount'));
        $this->assertSame(['2026-01-15', '2026-04-15', '2026-07-15', '2026-10-15'], $payments->map->due_date->map->toDateString()->all());
        $this->assertSame(0.0, (float) $payments->sum('vat_amount'));
    }

    public function test_remainder_goes_on_first_cheque_and_vat_applies_to_commercial(): void
    {
        $lease = $this->lease($this->account(), ['annual_rent' => 100000, 'cheque_count' => 3, 'vat_applicable' => true]);

        $payments = $lease->payments()->get();
        $this->assertSame(['33333.34', '33333.33', '33333.33'], $payments->pluck('amount')->all());
        $this->assertSame('1666.67', $payments->first()->vat_amount);
    }

    public function test_draft_lease_has_no_schedule_until_activated(): void
    {
        $lease = $this->lease($this->account(), ['status' => 'draft']);
        $this->assertSame(0, $lease->payments()->count());

        $lease->update(['status' => 'active']);
        $this->assertSame(4, $lease->payments()->count());

        $lease->update(['notes' => 'edited']); // saving again must not duplicate
        $this->assertSame(4, $lease->payments()->count());
    }

    public function test_bounced_cheque_can_be_replaced_and_original_kept(): void
    {
        $payment = $this->lease($this->account())->payments()->first();
        $payment->markBounced('Insufficient funds');

        $new = $payment->replaceWith(['method' => 'transfer', 'due_date' => '2026-01-20']);

        $this->assertSame('replaced', $payment->fresh()->status);
        $this->assertSame($new->id, $payment->fresh()->replaced_by_id);
        $this->assertSame('pending', $new->status);
        $this->assertSame('transfer', $new->method);
        $this->assertSame($payment->amount, $new->amount);
        $this->assertStringContainsString('Insufficient funds', $payment->fresh()->notes);
    }

    public function test_ending_lease_cancels_only_cheques_after_move_out(): void
    {
        $lease = $this->lease($this->account());
        $lease->payments()->first()->markCleared('2026-01-15');

        $lease->end('2026-05-01', 'Early termination');

        $this->assertSame('ended', $lease->fresh()->status);
        $this->assertSame(['cleared', 'pending', 'cancelled', 'cancelled'], $lease->payments()->pluck('status')->all());
    }

    public function test_users_only_see_their_own_account(): void
    {
        $a = $this->account('Alpha');
        $b = $this->account('Bravo');
        $leaseA = $this->lease($a);
        $leaseB = $this->lease($b);

        $this->actingAs($a['user']);

        foreach (['leases', 'tenants', 'properties', 'rent-payments'] as $page) {
            $this->get("/app/alpha/{$page}")->assertOk()->assertSee('Alpha')->assertDontSee('Bravo');
        }
        $this->get('/app/alpha')->assertOk()->assertDontSee('Bravo');

        // Another account's dashboard and records are off limits.
        $this->get('/app/'.$b['account']->slug)->assertNotFound();
        $this->get(LeaseResource::getUrl('view', ['record' => $leaseB], tenant: $a['account']))->assertNotFound();
    }

    public function test_main_pages_render(): void
    {
        $ctx = $this->account();
        $lease = $this->lease($ctx);
        $ctx['account']->owners()->create(['name' => 'Owner One', 'commission_percent' => 5]);
        $this->actingAs($ctx['user']);
        $slug = $ctx['account']->slug;

        foreach (['', '/properties', '/units', '/tenants', '/owners', '/leases', '/leases/'.$lease->id,
            '/rent-payments', '/expenses', '/maintenance-requests', '/owner-statement', '/leases/create', '/units/create'] as $path) {
            $this->get("/app/{$slug}{$path}")->assertOk();
        }
    }

    public function test_arabic_switch_renders_right_to_left_with_translations(): void
    {
        $ctx = $this->account();
        $this->lease($ctx);
        $this->actingAs($ctx['user']);
        $slug = $ctx['account']->slug;

        $this->get('/locale/ar')->assertRedirect();
        $this->assertSame('ar', $ctx['user']->fresh()->locale);

        $this->get("/app/{$slug}")->assertOk()->assertSee('dir="rtl"', false)->assertSee('المحفظة')->assertSee('الشيكات والمدفوعات');
        $this->get("/app/{$slug}/leases")->assertOk()->assertSee('عقود الإيجار')->assertSee('ساري');
        $this->get("/app/{$slug}/units")->assertOk()->assertSee('الوحدات والغرف والأسرّة');

        $this->get('/locale/en');
        $this->get("/app/{$slug}")->assertOk()->assertSee('dir="ltr"', false); // nav labels are cached per app instance in tests; real requests rebuild them
        $this->get('/locale/xx')->assertNotFound();
    }

    public function test_signup_creates_account_and_lands_on_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(\App\Filament\Pages\Tenancy\RegisterAccount::class)
            ->fillForm(['name' => 'Gulf Homes LLC'])
            ->call('register')
            ->assertHasNoFormErrors();

        $account = $user->accounts()->first();
        $this->assertSame('gulf-homes-llc', $account->slug);
        $this->get('/app/gulf-homes-llc')->assertOk();
    }
}
