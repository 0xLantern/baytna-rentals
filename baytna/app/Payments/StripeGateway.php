<?php

namespace App\Payments;

use Stripe\StripeClient;

/**
 * The only place that talks to Stripe. Charges are "direct charges" on the landlord's own
 * connected account (Stripe Connect, Standard), so rent never passes through Baytna.
 * Tests swap this class for a fake via the container.
 */
class StripeGateway
{
    private function client(): StripeClient
    {
        return new StripeClient(config('services.stripe.secret'));
    }

    /**
     * Accounts v2 (Stripe rejects v1 "standard" creation for new platforms). A full-dashboard merchant
     * account is the v2 equivalent of a Standard account: the landlord owns it and Stripe collects fees and losses.
     */
    public function createConnectedAccount(string $email, string $businessName): string
    {
        return $this->client()->v2->core->accounts->create([
            'contact_email' => $email,
            'display_name' => $businessName,
            'identity' => ['country' => 'ae'],
            'dashboard' => 'full',
            'defaults' => ['responsibilities' => ['fees_collector' => 'stripe', 'losses_collector' => 'stripe']],
            'configuration' => ['merchant' => ['capabilities' => ['card_payments' => ['requested' => true]]]],
        ])->id;
    }

    public function onboardingUrl(string $accountId, string $refreshUrl, string $returnUrl): string
    {
        return $this->client()->v2->core->accountLinks->create([
            'account' => $accountId,
            'use_case' => ['type' => 'account_onboarding', 'account_onboarding' => [
                'collection_options' => ['fields' => 'eventually_due'],
                'refresh_url' => $refreshUrl,
                'return_url' => $returnUrl,
            ]],
        ])->url;
    }

    public function chargesEnabled(string $accountId): bool
    {
        return (bool) $this->client()->accounts->retrieve($accountId)->charges_enabled;
    }

    // --- Landlord subscriptions (on Baytna's own Stripe account, not a connected one) ---

    /** $plan carries the price for its billing interval (Subscriptions::priced). */
    private function planPrice(array $plan): array
    {
        return ['currency' => 'aed', 'unit_amount' => (int) round($plan['price'] * 100), 'recurring' => ['interval' => $plan['interval'] ?? 'month']];
    }

    /** @return string Checkout URL */
    public function createSubscriptionCheckout(array $plan, array $metadata, ?string $customerId, string $email, string $successUrl, string $cancelUrl): string
    {
        return $this->client()->checkout->sessions->create(array_filter([
            'mode' => 'subscription',
            'line_items' => [['quantity' => 1, 'price_data' => $this->planPrice($plan) + ['product_data' => ['name' => config('app.name').' '.$plan['name']]]]],
            'subscription_data' => ['metadata' => $metadata],
            'metadata' => $metadata,
            'customer' => $customerId,
            'customer_email' => $customerId ? null : $email,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ]))->url;
    }

    /** @return array{status: ?string, mode: ?string, customer: ?string, subscription: ?string, metadata: array} */
    public function retrieveSubscriptionCheckout(string $sessionId): array
    {
        $s = $this->client()->checkout->sessions->retrieve($sessionId);

        return ['status' => $s->status, 'mode' => $s->mode, 'customer' => $s->customer, 'subscription' => $s->subscription, 'metadata' => $s->metadata?->toArray() ?? []];
    }

    /** @return array{status: string, plan: ?string, interval: ?string} */
    public function retrieveSubscription(string $subscriptionId): array
    {
        $s = $this->client()->subscriptions->retrieve($subscriptionId);

        return ['status' => $s->status, 'plan' => $s->metadata['plan'] ?? null, 'interval' => $s->items->data[0]->price->recurring->interval ?? null];
    }

    /** Switch plan or interval now; Stripe prorates (a monthly/yearly change bills right away, minus unused time). */
    public function changePlan(string $subscriptionId, string $planKey, array $plan): void
    {
        $stripe = $this->client();
        $item = $stripe->subscriptions->retrieve($subscriptionId)->items->data[0];

        // One Stripe product per plan, so invoices name the plan. (Products that Checkout creates can't be renamed.)
        $productId = 'baytna_plan_'.$planKey;
        try {
            $stripe->products->retrieve($productId);
        } catch (\Stripe\Exception\InvalidRequestException) {
            $stripe->products->create(['id' => $productId, 'name' => config('app.name').' '.$plan['name']]);
        }

        // Monthly <-> yearly is charged now; left on the next invoice, a switch to yearly would run a year unpaid.
        $intervalChange = ($item->price->recurring->interval ?? 'month') !== ($plan['interval'] ?? 'month');

        $stripe->subscriptions->update($subscriptionId, [
            'items' => [['id' => $item->id, 'price_data' => $this->planPrice($plan) + ['product' => $productId]]],
            'metadata' => ['plan' => $planKey],
            'proration_behavior' => $intervalChange ? 'always_invoice' : 'create_prorations',
            'payment_behavior' => $intervalChange ? 'error_if_incomplete' : 'allow_incomplete',
        ]);
    }

    /** Stripe-hosted page to update the card, see invoices or cancel. */
    public function billingPortalUrl(string $customerId, string $returnUrl): string
    {
        $stripe = $this->client();
        $config = collect($stripe->billingPortal->configurations->all(['active' => true, 'limit' => 1])->data)->first()
            ?? $stripe->billingPortal->configurations->create([
                'business_profile' => ['headline' => config('app.name')],
                'features' => [
                    'invoice_history' => ['enabled' => true],
                    'payment_method_update' => ['enabled' => true],
                    'subscription_cancel' => ['enabled' => true, 'mode' => 'at_period_end'],
                ],
            ]);

        return $stripe->billingPortal->sessions->create(['customer' => $customerId, 'return_url' => $returnUrl, 'configuration' => $config->id])->url;
    }

    /** @return array{id: string, url: string} */
    public function createCheckout(string $accountId, array $lines, array $metadata, string $email = null, string $successUrl = '', string $cancelUrl = '', string $locale = 'auto'): array
    {
        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => array_map(fn ($l) => [
                'quantity' => 1,
                'price_data' => ['currency' => 'aed', 'unit_amount' => $l['fils'], 'product_data' => ['name' => $l['name']]],
            ], $lines),
            'payment_intent_data' => ['metadata' => $metadata],
            'metadata' => $metadata,
            'customer_email' => $email,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'locale' => $locale,
            'expires_at' => now()->addMinutes(60)->timestamp,
        ], ['stripe_account' => $accountId]);

        return ['id' => $session->id, 'url' => $session->url];
    }

    /** @return array{status: ?string, payment_status: ?string, amount_total: ?int, currency: ?string, payment_intent: ?string} */
    public function retrieveSession(string $accountId, string $sessionId): array
    {
        $s = $this->client()->checkout->sessions->retrieve($sessionId, [], ['stripe_account' => $accountId]);

        return [
            'status' => $s->status,
            'payment_status' => $s->payment_status,
            'amount_total' => $s->amount_total,
            'currency' => $s->currency,
            'payment_intent' => is_string($s->payment_intent) ? $s->payment_intent : $s->payment_intent?->id,
        ];
    }
}
