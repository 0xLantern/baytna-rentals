<?php

namespace Tests\Feature;

use App\Filament\Pages\Billing;
use App\Filament\Resources\Units\Pages\CreateUnit;
use App\Models\Account;
use App\Models\User;
use App\Payments\StripeGateway;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Stripe is replaced by a fake; nothing here calls the network. */
class FakeBillingStripe extends StripeGateway
{
    public array $subs = [];
    public array $sessions = [];
    public array $changes = [];

    public function createSubscriptionCheckout(array $plan, array $metadata, ?string $customerId, string $email, string $successUrl, string $cancelUrl): string
    {
        $this->sessions['cs_sub_1'] = ['status' => 'open', 'mode' => 'subscription', 'customer' => null, 'subscription' => null, 'metadata' => $metadata, 'price' => $plan['price'], 'interval' => $plan['interval']];

        return 'https://checkout.stripe.test/cs_sub_1';
    }

    public function pay(string $id): void
    {
        $this->subs['sub_1'] = ['status' => 'active', 'plan' => $this->sessions[$id]['metadata']['plan'], 'interval' => $this->sessions[$id]['interval']];
        $this->sessions[$id] = ['status' => 'complete', 'customer' => 'cus_1', 'subscription' => 'sub_1'] + $this->sessions[$id];
    }

    public function retrieveSubscriptionCheckout(string $sessionId): array { return $this->sessions[$sessionId]; }
    public function retrieveSubscription(string $subscriptionId): array { return $this->subs[$subscriptionId]; }

    public function changePlan(string $subscriptionId, string $planKey, array $plan): void
    {
        $this->changes[] = [$planKey, $plan['interval'], $plan['price']];
        $this->subs[$subscriptionId] = ['plan' => $planKey, 'interval' => $plan['interval']] + $this->subs[$subscriptionId];
    }

    public function billingPortalUrl(string $customerId, string $returnUrl): string { return 'https://billing.stripe.test/'.$customerId; }
}

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private FakeBillingStripe $stripe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        config(['services.stripe.secret' => 'sk_test_x', 'services.stripe.webhook_secret' => 'whsec_connect', 'services.stripe.billing_webhook_secret' => 'whsec_billing']);
        $this->stripe = new FakeBillingStripe;
        $this->app->instance(StripeGateway::class, $this->stripe);
    }

    private function landlord(string $name = 'Alpha'): array
    {
        $user = User::factory()->create();
        $account = Account::create(['name' => "$name LLC", 'slug' => str($name)->slug()]);
        $account->users()->attach($user);
        $property = $account->properties()->create(['name' => "$name Tower", 'type' => 'apartment_building']);

        return compact('user', 'account', 'property');
    }

    private function panel(array $l): void
    {
        $this->actingAs($l['user']);
        Filament::setCurrentPanel('app');
        Filament::setTenant($l['account']->fresh());
        Filament::bootCurrentPanel(); // registers tenant scoping, as a real panel request does
    }

    private function unitForm(array $l, string $code): array
    {
        return ['property_id' => $l['property']->id, 'kind' => 'unit', 'code' => $code, 'capacity' => 1, 'annual_rent' => 1000, 'status' => 'available'];
    }

    public function test_new_account_gets_30_day_trial_and_can_work(): void
    {
        $l = $this->landlord();
        $this->assertTrue($l['account']->onTrial());
        $this->assertEqualsWithDelta(30, now()->diffInDays($l['account']->trial_ends_at), 0.01);
        $this->assertNull($l['account']->unitLimit());

        $this->panel($l);
        Livewire::test(CreateUnit::class)->fillForm($this->unitForm($l, '101'))->call('create')->assertHasNoFormErrors();
        $this->assertSame(1, $l['account']->units()->count());
        $this->get('/app/alpha')->assertOk()->assertSee('Free trial');
    }

    public function test_expired_trial_is_read_only_in_panel_but_records_stay_visible(): void
    {
        $l = $this->landlord();
        $unit = $l['account']->units()->create(['property_id' => $l['property']->id, 'kind' => 'unit', 'code' => '101']);
        $l['account']->update(['trial_ends_at' => now()->subDay()]);
        $this->panel($l);

        Livewire::test(CreateUnit::class)->assertForbidden(); // "New" pages are closed

        Livewire::test(\App\Filament\Resources\Units\Pages\EditUnit::class, ['record' => $unit->id])
            ->fillForm(['code' => 'CHANGED'])->call('save')->assertNotified('Your account is read-only');
        $this->assertSame('101', $unit->fresh()->code);

        $this->get('/app/alpha/units')->assertOk()->assertSee('101')->assertSee('Your account is read-only');
        $this->get('/app/alpha/billing')->assertOk()->assertSee('Your free trial has ended.');
    }

    public function test_lapsed_landlord_pauses_tenant_submissions_but_not_viewing(): void
    {
        $l = $this->landlord();
        $unit = $l['account']->units()->create(['property_id' => $l['property']->id, 'kind' => 'unit', 'code' => '101', 'annual_rent' => 12000]);
        $tenant = $l['account']->tenants()->create(['name' => 'T Renter', 'phone' => '0501234567', 'email' => 't@example.test']);
        $tenant->forceFill(['password' => 'secret-pass', 'portal_activated_at' => now()])->save();
        $lease = $l['account']->leases()->create(['unit_id' => $unit->id, 'tenant_id' => $tenant->id, 'start_date' => today(), 'end_date' => today()->addYear(), 'annual_rent' => 12000, 'cheque_count' => 4, 'status' => 'active']);
        $l['account']->update(['trial_ends_at' => now()->subDay()]);
        $p = $lease->payments()->first();

        $this->actingAs($tenant, 'tenant');
        $this->get('/portal/payments')->assertOk();
        $this->from('/portal/repairs')->post('/portal/repairs', ['unit_id' => $unit->id, 'category' => 'ac', 'title' => 'AC'])->assertRedirect('/portal/repairs')->assertSessionHas('status');
        $this->post("/portal/payments/{$p->id}/proof", ['method' => 'transfer', 'amount' => '3000', 'paid_on' => today()->toDateString(), 'file' => UploadedFile::fake()->image('x.jpg')])->assertSessionHas('status');
        $this->assertSame(0, $l['account']->maintenanceRequests()->count() + $l['account']->paymentSubmissions()->count());
    }

    public function test_subscribe_via_checkout_then_plan_limit_then_upgrade(): void
    {
        $l = $this->landlord();
        $l['account']->update(['trial_ends_at' => now()->subDay()]);
        $this->panel($l);

        Livewire::test(Billing::class)->call('subscribe', 'starter')->assertRedirect('https://checkout.stripe.test/cs_sub_1');
        $this->assertSame(['baytna_account_id' => (string) $l['account']->id, 'plan' => 'starter'], $this->stripe->sessions['cs_sub_1']['metadata']);

        // Coming back before paying changes nothing.
        $this->get("/billing/{$l['account']->id}/return?session_id=cs_sub_1")->assertNotFound();
        $this->assertFalse($l['account']->fresh()->canWrite());

        $this->stripe->pay('cs_sub_1');
        $this->get("/billing/{$l['account']->id}/return?session_id=cs_sub_1")->assertRedirect();
        $account = $l['account']->fresh();
        $this->assertSame(['active', 'starter', 'cus_1', 'sub_1', 10], [$account->subscription_status, $account->plan, $account->stripe_customer_id, $account->stripe_subscription_id, $account->unitLimit()]);

        // Starter allows 10.
        $this->panel($l); // a new request sees the paid account
        foreach (range(1, 10) as $i) {
            $account->units()->create(['property_id' => $l['property']->id, 'kind' => 'unit', 'code' => "U$i"]);
        }
        $this->panel($l);
        Livewire::test(CreateUnit::class)->fillForm($this->unitForm($l, 'U11'))->call('create')->assertNotified('Plan limit reached');
        $this->assertSame(10, $account->units()->count());

        // Switching plan uses the existing subscription, no second checkout.
        Livewire::test(Billing::class)->call('subscribe', 'growth')->assertNoRedirect()->assertNotified('Plan changed');
        $this->assertSame([['growth', 'month', 149]], $this->stripe->changes);
        $this->assertSame(50, $account->fresh()->unitLimit());

        $this->panel($l);
        Livewire::test(CreateUnit::class)->fillForm($this->unitForm($l, 'U11'))->call('create')->assertHasNoFormErrors();
        $this->assertSame(11, $account->units()->count());

        Livewire::test(Billing::class)->call('manage')->assertRedirect('https://billing.stripe.test/cus_1');
    }

    public function test_yearly_plan_costs_ten_months_and_can_switch_back_to_monthly(): void
    {
        $l = $this->landlord();
        $this->panel($l);

        Livewire::test(Billing::class)->assertSee("AED\u{a0}49.00")->set('interval', 'year')->assertSee("AED\u{a0}490.00")->assertSee("AED\u{a0}588.00")
            ->call('subscribe', 'starter')->assertRedirect('https://checkout.stripe.test/cs_sub_1');
        $this->assertSame([490, 'year'], [$this->stripe->sessions['cs_sub_1']['price'], $this->stripe->sessions['cs_sub_1']['interval']]);

        $this->stripe->pay('cs_sub_1');
        $this->get("/billing/{$l['account']->id}/return?session_id=cs_sub_1")->assertRedirect();
        $this->assertSame(['starter', 'year'], [$l['account']->fresh()->plan, $l['account']->fresh()->billing_interval]);

        // The page opens on yearly prices; the same plan paid monthly is a switch on the existing subscription.
        $this->panel($l);
        Livewire::test(Billing::class)->assertSet('interval', 'year')->set('interval', 'month')
            ->assertSee('Switch to monthly')->call('subscribe', 'starter')->assertNotified('Plan changed');
        $this->assertSame([['starter', 'month', 49]], $this->stripe->changes);
        $this->assertSame('month', $l['account']->fresh()->billing_interval);

        $this->panel($l);
        Livewire::test(Billing::class)->set('interval', 'weekly')->call('subscribe', 'starter')->assertStatus(404);
    }

    public function test_another_landlord_cannot_claim_a_checkout_and_unknown_plan_is_rejected(): void
    {
        $a = $this->landlord('Alpha');
        $b = $this->landlord('Bravo');
        $this->panel($a);
        Livewire::test(Billing::class)->call('subscribe', 'starter');
        $this->stripe->pay('cs_sub_1');

        $this->actingAs($b['user'])->get("/billing/{$b['account']->id}/return?session_id=cs_sub_1")->assertNotFound();
        $this->actingAs($b['user'])->get("/billing/{$a['account']->id}/return?session_id=cs_sub_1")->assertNotFound();

        $this->panel($a);
        Livewire::test(Billing::class)->call('subscribe', 'free-forever')->assertStatus(404);
    }

    public function test_signed_platform_webhook_syncs_status_and_failed_payment_makes_read_only(): void
    {
        $l = $this->landlord();
        $l['account']->update(['trial_ends_at' => now()->subDay(), 'stripe_customer_id' => 'cus_1', 'stripe_subscription_id' => 'sub_1', 'subscription_status' => 'active', 'plan' => 'starter']);
        $this->stripe->subs['sub_1'] = ['status' => 'past_due', 'plan' => 'starter', 'interval' => 'month'];

        $send = function (string $secret) {
            $payload = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'customer.subscription.updated',
                'data' => ['object' => ['id' => 'sub_1', 'object' => 'subscription']]]);
            $t = time();

            return $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => "t=$t,v1=".hash_hmac('sha256', "$t.$payload", $secret), 'CONTENT_TYPE' => 'application/json'], $payload);
        };

        $send('whsec_wrong')->assertStatus(400);
        $this->assertTrue($l['account']->fresh()->canWrite());

        $send('whsec_billing')->assertOk();
        $this->assertSame('past_due', $l['account']->fresh()->subscription_status);
        $this->assertFalse($l['account']->fresh()->canWrite());

        $this->stripe->subs['sub_1']['status'] = 'active';
        $send('whsec_billing')->assertOk();
        $this->assertTrue($l['account']->fresh()->canWrite());
    }
}
