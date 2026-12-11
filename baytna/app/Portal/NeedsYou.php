<?php

namespace App\Portal;

use App\Models\Lease;
use App\Models\RentPayment;
use App\Models\Tenant;
use Illuminate\Support\Collection;

/**
 * The tenant home screen's "Needs you" list: only things the tenant must act on now.
 * Each item: tone (danger|warning), title, detail, action label + url (nullable).
 */
class NeedsYou
{
    public const DUE_SOON_DAYS = 7;

    public static function for(Tenant $tenant): Collection
    {
        $items = collect();

        $payments = RentPayment::query()
            ->whereIn('lease_id', $tenant->leases()->where('status', 'active')->pluck('id'))
            ->whereIn('status', ['pending', 'bounced'])
            ->with(['lease', 'submissions' => fn ($q) => $q->latest()])
            ->orderBy('due_date')
            ->get();

        foreach ($payments as $p) {
            $latest = $p->submissions->first();
            if ($latest?->status === 'pending') {
                continue; // proof sent; the landlord owes the next step
            }

            $label = __('Payment :n of :total', ['n' => $p->sequence, 'total' => $p->lease->cheque_count]);
            $amount = \App\Support\Money::format($p->total);
            $act = ['action' => __('Send proof of payment'), 'url' => route('portal.payments.proof', $p), 'payment' => $p];

            if ($latest?->status === 'rejected') {
                $items->push(['tone' => 'danger', 'title' => __('Your payment proof was not accepted'),
                    'detail' => $label.' · '.$amount.($latest->review_note ? ' · '.$latest->review_note : '')] + $act);
            } elseif ($p->status === 'bounced') {
                $items->push(['tone' => 'danger', 'title' => __('Cheque :number bounced', ['number' => $p->cheque_number ?: '#'.$p->sequence]),
                    'detail' => $amount.' · '.__('Pay by transfer or give a new cheque, then send proof.')] + $act);
            } elseif ($p->method !== 'cheque' && $p->due_date->lt(today())) {
                $items->push(['tone' => 'danger', 'title' => __('Payment overdue'),
                    'detail' => $label.' · '.$amount.' · '.__('was due :date', ['date' => $p->due_date->translatedFormat('j M')])] + $act);
            } elseif ($p->method !== 'cheque' && $p->due_date->lte(today()->addDays(self::DUE_SOON_DAYS))) {
                $items->push(['tone' => 'warning', 'title' => __('Payment due :date', ['date' => $p->due_date->translatedFormat('j M')]),
                    'detail' => $label.' · '.$amount] + $act);
            }
        }

        if ($tenant->emirates_id_expiry && $tenant->emirates_id_expiry->lte(today()->addDays(30))) {
            $items->push(['tone' => 'warning',
                'title' => $tenant->emirates_id_expiry->isPast() ? __('Your Emirates ID has expired') : __('Your Emirates ID expires :date', ['date' => $tenant->emirates_id_expiry->translatedFormat('j M Y')]),
                'detail' => __('Send a copy of the renewed ID to your landlord.'), 'action' => null, 'url' => null]);
        }

        $tenant->leases()->where('status', 'active')->whereDate('end_date', '<=', today()->addDays(60))->get()
            ->each(fn (Lease $l) => $items->push(['tone' => 'warning',
                'title' => __('Your lease ends :date', ['date' => $l->end_date->translatedFormat('j M Y')]),
                'detail' => __('Tell your landlord if you want to renew.'), 'action' => null, 'url' => null]));

        return $items;
    }
}
