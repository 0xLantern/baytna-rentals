<?php

namespace App\Payments;

use App\Models\CardPayment;
use App\Models\RentPayment;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/** Starts a card payment for a rent instalment and settles it once Stripe confirms. */
class CardPayments
{
    public function __construct(private StripeGateway $stripe) {}

    public static function payable(RentPayment $payment): bool
    {
        return in_array($payment->status, ['pending', 'bounced'], true)
            && $payment->lease?->status === 'active'
            && $payment->account->acceptsCards()
            && $payment->account->canWrite(); // landlord's Baytna plan is active
    }

    /** Creates a Checkout session on the landlord's Stripe account; returns the URL to send the tenant to. */
    public function start(Tenant $tenant, RentPayment $payment): string
    {
        abort_unless(self::payable($payment), 404);

        $account = $payment->account;
        $amount = round($payment->total, 2); // rent incl. VAT, computed here, never taken from the browser
        $surcharge = $account->cardSurcharge($amount);
        $lang = app()->getLocale();

        $lines = [['name' => __('Rent :lease, payment :n of :total', ['lease' => $payment->lease->number, 'n' => $payment->sequence, 'total' => $payment->lease->cheque_count]), 'fils' => (int) round($amount * 100)]];
        if ($surcharge > 0) {
            $lines[] = ['name' => __('Card fee (:percent%)', ['percent' => rtrim(rtrim(number_format((float) $account->card_surcharge_percent, 2), '0'), '.')]), 'fils' => (int) round($surcharge * 100)];
        }

        $card = new CardPayment([
            'account_id' => $account->id, 'rent_payment_id' => $payment->id, 'tenant_id' => $tenant->id,
            'amount' => $amount, 'surcharge' => $surcharge,
        ]);

        $session = $this->stripe->createCheckout(
            $account->stripe_account_id,
            $lines,
            ['rent_payment_id' => (string) $payment->id, 'baytna_account_id' => (string) $account->id],
            $tenant->email,
            route('portal.card.return', $payment).'?session_id={CHECKOUT_SESSION_ID}',
            route('portal.payments'),
            $lang === 'ar' ? 'ar' : 'en',
        );

        $card->stripe_session_id = $session['id'];
        $card->save();

        return $session['url'];
    }

    /**
     * Checks the session with Stripe and, if paid in full, records the rent as received.
     * Safe to call many times (return page and webhook both call it).
     */
    public function settle(CardPayment $card): bool
    {
        if ($card->status === 'paid') {
            return true;
        }

        $s = $this->stripe->retrieveSession($card->account->stripe_account_id, $card->stripe_session_id);

        if ($s['status'] === 'expired') {
            $card->update(['status' => 'expired']);

            return false;
        }

        $paidInFull = $s['payment_status'] === 'paid' && $s['currency'] === 'aed' && (int) $s['amount_total'] === $card->total_fils;
        if (! $paidInFull) {
            return false;
        }

        DB::transaction(function () use ($card, $s) {
            $card = CardPayment::lockForUpdate()->find($card->id);
            if ($card->status === 'paid') {
                return;
            }

            $payment = $card->rentPayment;
            if ($payment->status === 'bounced') {
                $payment = $payment->replaceWith(['method' => 'card', 'due_date' => $payment->due_date]);
            }
            if (! in_array($payment->status, ['cleared', 'cancelled'], true)) {
                $payment->update(['method' => 'card', 'cheque_number' => null, 'bank' => 'Stripe '.$s['payment_intent']]);
                $payment->markCleared(today()->toDateString());
            }

            $card->update(['status' => 'paid', 'paid_at' => now(), 'stripe_payment_intent' => $s['payment_intent'], 'rent_payment_id' => $payment->id]);
        });

        return true;
    }
}
