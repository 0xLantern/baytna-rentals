<?php

namespace Tests\Feature;

use App\Filament\Pages\WhatsAppReminders as RemindersPage;
use App\Models\Account;
use App\Models\Lease;
use App\Models\PaymentSubmission;
use App\Models\User;
use App\Reminders\WhatsAppReminders;
use App\Support\WhatsApp;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsAppRemindersTest extends TestCase
{
    use RefreshDatabase;

    private function rental(string $name = 'Alpha', array $lease = []): array
    {
        $user = User::factory()->create();
        $account = Account::create(['name' => "$name LLC", 'slug' => str($name)->slug()]);
        $account->users()->attach($user);
        $property = $account->properties()->create(['name' => "$name Tower", 'type' => 'apartment_building']);
        $unit = $account->units()->create(['property_id' => $property->id, 'kind' => 'unit', 'code' => '101', 'annual_rent' => 48000]);
        $tenant = $account->tenants()->create(['name' => "$name Renter", 'phone' => '050 123 4567']);
        $lease = $account->leases()->create($lease + [
            'unit_id' => $unit->id, 'tenant_id' => $tenant->id,
            'start_date' => today()->subMonths(5), 'end_date' => today()->addMonths(7),
            'annual_rent' => 48000, 'cheque_count' => 4, 'status' => 'active',
        ]);

        return compact('user', 'account', 'tenant', 'lease');
    }

    public function test_uae_phone_numbers_become_wa_me_numbers(): void
    {
        $this->assertSame('971501234567', WhatsApp::number('050 123 4567'));
        $this->assertSame('971501234567', WhatsApp::number('+971 50 123 4567'));
        $this->assertSame('971501234567', WhatsApp::number('00971501234567'));
        $this->assertSame('971501234567', WhatsApp::number('501234567'));
        $this->assertSame('639171234567', WhatsApp::number('+63 917 123 4567'));
        $this->assertNull(WhatsApp::number('04 123 4567'));
        $this->assertNull(WhatsApp::number(''));
        $this->assertStringStartsWith('https://wa.me/971501234567?text=Hello%20', WhatsApp::link('0501234567', 'Hello there'));
    }

    public function test_each_reminder_kind_appears_once_with_tenant_language(): void
    {
        $r = $this->rental(lease: ['end_date' => today()->addDays(60)]);
        [$due, $bounced] = $r['lease']->payments()->take(2)->get()->all();
        $due->update(['due_date' => today()->addDays(2), 'cheque_number' => '700001']);
        $bounced->update(['cheque_number' => '700002']);
        $bounced->markBounced();
        $proof = PaymentSubmission::create(['account_id' => $r['account']->id, 'rent_payment_id' => $due->id, 'tenant_id' => $r['tenant']->id,
            'amount' => 12000, 'paid_on' => today(), 'method' => 'transfer', 'file_path' => 'p.jpg']);
        $proof->reject($r['user'], 'Blurry photo');

        $items = WhatsAppReminders::due($r['account']);
        $this->assertSame(['bounced', 'due_soon', 'proof_rejected', 'lease_ending'], $items->pluck('kind')->all());
        $this->assertStringContainsString('700002', $items[0]['message']);
        $this->assertStringContainsString('Blurry photo', $items[2]['message']);
        $this->assertStringStartsWith('https://wa.me/971501234567?text=', $items[0]['url']);

        $r['tenant']->update(['locale' => 'ar']);
        $this->assertStringContainsString('أعاد البنك شيكك 700002', WhatsAppReminders::due($r['account'])[0]['message']);
    }

    public function test_sent_and_skipped_reminders_leave_the_list(): void
    {
        $r = $this->rental();
        $r['lease']->payments()->first()->markBounced();
        $r['lease']->payments()->skip(1)->first()->update(['due_date' => today()->addDay()]);
        $this->actingAs($r['user']);
        Filament::setCurrentPanel('app');
        Filament::setTenant($r['account']);

        [$a, $b] = WhatsAppReminders::due($r['account'])->pluck('key')->all();

        Livewire::test(RemindersPage::class)->assertSee('Open WhatsApp')
            ->call('markSent', $a)->call('skip', $b)
            ->assertSee('No reminders to send right now.');

        $this->assertSame(['sent', 'skipped'], \App\Models\ReminderLog::orderBy('id')->pluck('outcome')->all());
        $this->assertCount(0, WhatsAppReminders::due($r['account']));
    }

    public function test_pending_proof_hides_bounced_reminder_and_accounts_are_separate(): void
    {
        $a = $this->rental('Alpha');
        $b = $this->rental('Bravo');
        $p = $a['lease']->payments()->first();
        $p->markBounced();
        $b['lease']->payments()->first()->markBounced();

        PaymentSubmission::create(['account_id' => $a['account']->id, 'rent_payment_id' => $p->id, 'tenant_id' => $a['tenant']->id,
            'amount' => 12000, 'paid_on' => today(), 'method' => 'transfer', 'file_path' => 'p.jpg']);

        $this->assertCount(0, WhatsAppReminders::due($a['account']));
        $this->assertSame(['Bravo Renter'], WhatsAppReminders::due($b['account'])->pluck('tenant.name')->all());

        // Alpha staff cannot log Bravo's reminder.
        $this->actingAs($a['user']);
        Filament::setCurrentPanel('app');
        Filament::setTenant($a['account']);
        $key = WhatsAppReminders::due($b['account'])->first()['key'];
        Livewire::test(RemindersPage::class)->call('markSent', $key)->assertStatus(404);
        $this->assertSame(0, \App\Models\ReminderLog::count());
    }
}
