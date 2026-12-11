<?php

namespace App\Payments;

use App\Models\Account;

/** Landlord subscriptions to Baytna. Stripe is the source of truth; the account row is a copy kept in sync. */
class Subscriptions
{
    public function __construct(private StripeGateway $stripe) {}

    public const INTERVALS = ['month', 'year'];

    public static function plan(string $key): array
    {
        return config("plans.plans.$key") ?? abort(404);
    }

    /** What one billing period costs: the monthly price, or annual_months of it for a year. */
    public static function price(array $plan, string $interval): float|int
    {
        return $interval === 'year' ? $plan['price'] * config('plans.annual_months') : $plan['price'];
    }

    /** The plan with the price for that interval, as the Stripe gateway expects it. */
    public static function priced(string $key, string $interval): array
    {
        abort_unless(in_array($interval, self::INTERVALS, true), 404);
        $plan = self::plan($key);

        return ['price' => self::price($plan, $interval), 'interval' => $interval] + $plan;
    }

    /** Returns the Stripe Checkout URL, or null when the plan was switched on an existing subscription. */
    public function subscribe(Account $account, string $key, string $interval, string $email, string $returnUrl, string $cancelUrl): ?string
    {
        $plan = self::priced($key, $interval);

        if ($account->subscribed() && $account->stripe_subscription_id) {
            $this->stripe->changePlan($account->stripe_subscription_id, $key, $plan);
            $this->sync($account);

            return null;
        }

        return $this->stripe->createSubscriptionCheckout(
            $plan,
            ['baytna_account_id' => (string) $account->id, 'plan' => $key],
            $account->stripe_customer_id,
            $account->email ?: $email,
            $returnUrl.'?session_id={CHECKOUT_SESSION_ID}',
            $cancelUrl,
        );
    }

    /** After Checkout (return page or webhook): attach the subscription to the account it was bought for. */
    public function completeCheckout(string $sessionId): ?Account
    {
        $s = $this->stripe->retrieveSubscriptionCheckout($sessionId);
        $account = Account::find($s['metadata']['baytna_account_id'] ?? null);

        if (! $account || $s['mode'] !== 'subscription' || $s['status'] !== 'complete' || ! $s['subscription']) {
            return null;
        }

        $account->update(['stripe_customer_id' => $s['customer'], 'stripe_subscription_id' => $s['subscription']]);
        $this->sync($account);

        return $account;
    }

    /** Copy status, plan and billing interval from Stripe. */
    public function sync(Account $account): void
    {
        $s = $this->stripe->retrieveSubscription($account->stripe_subscription_id);
        $account->update([
            'subscription_status' => $s['status'],
            'plan' => $s['plan'] ?? $account->plan,
            'billing_interval' => $s['interval'] ?? $account->billing_interval,
        ]);
    }

    public function portalUrl(Account $account, string $returnUrl): string
    {
        return $this->stripe->billingPortalUrl($account->stripe_customer_id, $returnUrl);
    }
}
