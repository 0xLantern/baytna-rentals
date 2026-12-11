<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CardPayment;
use App\Models\User;
use App\Payments\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stripe is replaced by a fake; nothing here calls the network. */
class FakeStripe extends StripeGateway
{
    public array $checkouts = [];
    public array $sessions = [];

    public function createConnectedAccount(string $email, string $businessName): string { return 'acct_fake'; }
    public function onboardingUrl(string $accountId, string $refreshUrl, string $returnUrl): string { return 'https://connect.stripe.test/onboard'; }
    public function chargesEnabled(string $accountId): bool { return true; }

    public function createCheckout(string $accountId, array $lines, array $metadata, string $email = null, string $successUrl = '', string $cancelUrl = '', string $locale = 'auto'): array
    {
        $id = 'cs_test_'.(count($this->checkouts) + 1);
        $this->checkouts[] = compact('accountId', 'lines', 'metadata', 'successUrl', 'locale') + ['id' => $id];
        $this->sessions[$id] = ['status' => 'open', 'payment_status' => 'unpaid', 'amount_total' => array_sum(array_column($lines, 'fils')), 'currency' => 'aed', 'payment_intent' => null];

        return ['id' => $id, 'url' => 'https://checkout.stripe.test/'.$id];
    }

    public function retrieveSession(string $accountId, string $sessionId): array { return $this->sessions[$sessionId]; }

    public function pay(string $id): void
    {
        $this->sessions[$id] = ['status' => 'complete', 'payment_status' => 'paid', 'payment_intent' => 'pi_123'] + $this->sessions[$id];
    }
}

class CardPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private FakeStripe $stripe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['services.stripe.secret' => 'sk_test_x', 'services.stripe.webhook_secret' => 'whsec_test']);
        $this->stripe = new FakeStripe;
        $this->app->instance(StripeGateway::class, $this->stripe);
    }

    private function rental(string $name = 'Alpha', bool $cards = true): array
    {
        $user = User::factory()->create();
        $account = Account::create(['name' => "$name LLC", 'slug' => str($name)->slug(), 'card_surcharge_percent' => 3,
            'stripe_account_id' => $cards ? 'acct_'.strtolower($name) : null, 'stripe_charges_enabled' => $cards]);
        $account->users()->attach($user);
        $property = $account->properties()->create(['name' => "$name Tower", 'type' => 'apartment_building']);
        $unit = $account->units()->create(['property_id' => $property->id, 'kind' => 'unit', 'code' => '101', 'annual_rent' => 40000]);
        $tenant = $account->tenants()->create(['name' => "$name Renter", 'phone' => '0501234567', 'email' => strtolower($name).'@example.test']);
        $tenant->forceFill(['password' => 'secret-pass', 'portal_activated_at' => now()])->save();
        $lease = $account->leases()->create(['unit_id' => $unit->id, 'tenant_id' => $tenant->id,
            'start_date' => today()->subMonth(), 'end_date' => today()->addMonths(11),
            'annual_rent' => 40000, 'cheque_count' => 4, 'status' => 'active', 'vat_applicable' => true]);

        return compact('user', 'account', 'tenant', 'lease');
    }

    public function test_tenant_pays_rent_plus_surcharge_and_payment_is_cleared(): void
    {
        $r = $this->rental();
        $p = $r['lease']->payments()->first(); // 10,000 + 500 VAT = 10,500
        $p->markBounced();

        $this->actingAs($r['tenant'], 'tenant')->get('/portal')->assertSee('Pay '.\App\Support\Money::format(10815).' by card')->assertSee('includes '.\App\Support\Money::format(315).' card fee');

        $this->post("/portal/payments/{$p->id}/card")->assertRedirect('https://checkout.stripe.test/cs_test_1');
        $checkout = $this->stripe->checkouts[0];
        $this->assertSame('acct_alpha', $checkout['accountId'], 'charge goes to the landlord\'s own Stripe account');
        $this->assertSame([1050000, 31500], array_column($checkout['lines'], 'fils'));

        // Coming back before paying changes nothing.
        $this->get("/portal/payments/{$p->id}/card/return?session_id=cs_test_1")->assertRedirect('/portal');
        $this->assertSame('bounced', $p->fresh()->status);

        $this->stripe->pay('cs_test_1');
        $this->get("/portal/payments/{$p->id}/card/return?session_id=cs_test_1")->assertSessionHas('status');

        $new = $p->fresh()->replacedBy;
        $this->assertSame(['replaced', 'cleared', 'card'], [$p->fresh()->status, $new->status, $new->method]);
        $card = CardPayment::sole();
        $this->assertSame(['paid', 'pi_123', $new->id], [$card->status, $card->stripe_payment_intent, $card->rent_payment_id]);

        // Settling twice is harmless.
        $this->get("/portal/payments/{$p->id}/card/return?session_id=cs_test_1");
        $this->assertSame(1, $r['lease']->payments()->where('status', 'cleared')->count());
    }

    public function test_underpaid_or_wrong_currency_session_is_not_accepted(): void
    {
        $r = $this->rental();
        $p = $r['lease']->payments()->first();
        $this->actingAs($r['tenant'], 'tenant')->post("/portal/payments/{$p->id}/card");
        $this->stripe->pay('cs_test_1');
        $this->stripe->sessions['cs_test_1']['amount_total'] = 100;

        $this->get("/portal/payments/{$p->id}/card/return?session_id=cs_test_1");
        $this->assertSame('pending', $p->fresh()->status);
        $this->assertSame('open', CardPayment::sole()->status);
    }

    public function test_signed_webhook_settles_and_bad_signature_is_rejected(): void
    {
        $r = $this->rental();
        $p = $r['lease']->payments()->first();
        $this->actingAs($r['tenant'], 'tenant')->post("/portal/payments/{$p->id}/card");
        $this->stripe->pay('cs_test_1');

        $payload = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'checkout.session.completed', 'account' => 'acct_alpha',
            'data' => ['object' => ['id' => 'cs_test_1', 'object' => 'checkout.session']]]);
        $t = time();
        $sig = 't='.$t.',v1='.hash_hmac('sha256', "$t.$payload", 'whsec_test');

        $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't='.$t.',v1=bad', 'CONTENT_TYPE' => 'application/json'], $payload)->assertStatus(400);
        $this->assertSame('pending', $p->fresh()->status);

        // Right signature but another landlord's Stripe account: ignored.
        $other = str_replace('acct_alpha', 'acct_other', $payload);
        $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't='.$t.',v1='.hash_hmac('sha256', "$t.$other", 'whsec_test'), 'CONTENT_TYPE' => 'application/json'], $other)->assertOk();
        $this->assertSame('pending', $p->fresh()->status);

        $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $payload)->assertOk();
        $this->assertSame(['cleared', 'card'], [$p->fresh()->status, $p->fresh()->method]);
    }

    public function test_no_card_option_without_stripe_or_for_other_tenants(): void
    {
        $a = $this->rental('Alpha', cards: false);
        $b = $this->rental('Bravo');
        $pa = $a['lease']->payments()->first();
        $pa->markBounced();

        $this->actingAs($a['tenant'], 'tenant')->get('/portal')->assertDontSee('by card');
        $this->post("/portal/payments/{$pa->id}/card")->assertNotFound();
        $this->post('/portal/payments/'.$b['lease']->payments()->first()->id.'/card')->assertNotFound();
        $this->assertSame([], $this->stripe->checkouts);
    }

    public function test_landlord_connects_stripe(): void
    {
        $r = $this->rental('Alpha', cards: false);
        $this->actingAs($r['user']);

        \Filament\Facades\Filament::setCurrentPanel('app');
        \Filament\Facades\Filament::setTenant($r['account']);
        \Livewire\Livewire::test(\App\Filament\Pages\Tenancy\EditAccount::class)
            ->callAction('connectStripe')->assertRedirect('https://connect.stripe.test/onboard');
        $this->assertSame('acct_fake', $r['account']->fresh()->stripe_account_id);

        $this->get("/stripe/connect/{$r['account']->id}/return")->assertRedirect();
        $this->assertTrue($r['account']->fresh()->stripe_charges_enabled);

        // Another landlord cannot finish this account's setup.
        $this->actingAs($this->rental('Bravo')['user'])->get("/stripe/connect/{$r['account']->id}/return")->assertNotFound();
    }
}
