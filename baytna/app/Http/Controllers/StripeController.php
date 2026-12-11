<?php

namespace App\Http\Controllers;

use App\Filament\Pages\Tenancy\EditAccount;
use App\Models\Account;
use App\Models\CardPayment;
use App\Models\RentPayment;
use App\Filament\Pages\Billing;
use App\Payments\CardPayments;
use App\Payments\Subscriptions;
use App\Payments\StripeGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeController
{
    /** Landlord comes back from Stripe onboarding. */
    public function connectReturn(Request $request, Account $account, StripeGateway $stripe)
    {
        abort_unless($request->user()->accounts()->whereKey($account)->exists() && $account->stripe_account_id, 404);

        $account->update(['stripe_charges_enabled' => $stripe->chargesEnabled($account->stripe_account_id)]);

        return redirect(EditAccount::profileUrl($account));
    }

    /** Onboarding link expired: make a fresh one. */
    public function connectRefresh(Request $request, Account $account, StripeGateway $stripe)
    {
        abort_unless($request->user()->accounts()->whereKey($account)->exists() && $account->stripe_account_id, 404);

        return redirect()->away($stripe->onboardingUrl($account->stripe_account_id, route('stripe.connect.refresh', $account), route('stripe.connect.return', $account)));
    }

    /** Tenant presses "Pay by card". */
    public function start(Request $request, RentPayment $payment, CardPayments $cards)
    {
        $tenant = $request->user('tenant');
        abort_unless($tenant->leases()->whereKey($payment->lease_id)->exists(), 404);

        return redirect()->away($cards->start($tenant, $payment));
    }

    /** Tenant comes back from Stripe Checkout. The webhook settles too; this just makes it instant. */
    public function return(Request $request, RentPayment $payment, CardPayments $cards)
    {
        $tenant = $request->user('tenant');
        $card = CardPayment::where('tenant_id', $tenant->id)->where('rent_payment_id', $payment->id)
            ->where('stripe_session_id', (string) $request->query('session_id'))->first();
        abort_unless($card, 404);

        $paid = $cards->settle($card);

        return redirect()->route('portal.home')->with('status', $paid
            ? __('Card payment received. Thank you. Your receipt is in Documents.')
            : __('Your card payment is still processing. This page will update once it is confirmed.'));
    }

    /** Landlord comes back from the subscription checkout. The webhook syncs too; this makes it instant. */
    public function billingReturn(Request $request, Account $account, Subscriptions $subscriptions)
    {
        abort_unless($request->user()->accounts()->whereKey($account)->exists(), 404);

        $done = $subscriptions->completeCheckout((string) $request->query('session_id'));
        abort_unless($done?->is($account), 404);

        return redirect(Billing::getUrl(tenant: $account));
    }

    /**
     * One URL for both Stripe webhook endpoints: Connect (tenants' card payments on landlords'
     * accounts) and platform (landlords' Baytna subscriptions). Each has its own signing secret.
     */
    public function webhook(Request $request, CardPayments $cards, Subscriptions $subscriptions)
    {
        $event = null;
        foreach (array_filter([config('services.stripe.webhook_secret'), config('services.stripe.billing_webhook_secret')]) as $secret) {
            try {
                $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
                break;
            } catch (SignatureVerificationException|\UnexpectedValueException) {
            }
        }
        if (! $event) {
            return response('Invalid signature', 400);
        }

        if (empty($event->account)) { // platform event: a landlord's subscription
            try {
                $object = $event->data->object;
                if ($event->type === 'checkout.session.completed' && ($object->mode ?? null) === 'subscription') {
                    $subscriptions->completeCheckout($object->id);
                } elseif (str_starts_with($event->type, 'customer.subscription.')
                    && $account = Account::where('stripe_subscription_id', $object->id)->first()) {
                    $subscriptions->sync($account); // re-reads the subscription from Stripe
                }
            } catch (\Throwable $e) {
                Log::error('Stripe subscription sync failed', ['event' => $event->type, 'error' => $e->getMessage()]);

                return response('Retry', 500);
            }

            return response('OK', 200);
        }

        if (! str_starts_with($event->type, 'checkout.session.')) {
            return response('Ignored', 200);
        }

        $card = CardPayment::where('stripe_session_id', $event->data->object->id ?? null)->with('account')->first();
        if (! $card || $card->account->stripe_account_id !== $event->account) {
            return response('Unknown session', 200); // not ours, or not this landlord's
        }

        try {
            $cards->settle($card); // re-reads the session from Stripe before recording anything
        } catch (\Throwable $e) {
            Log::error('Stripe settle failed', ['card_payment' => $card->id, 'error' => $e->getMessage()]);

            return response('Retry', 500); // Stripe retries
        }

        return response('OK', 200);
    }
}
