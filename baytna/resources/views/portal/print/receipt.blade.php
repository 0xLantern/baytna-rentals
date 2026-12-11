@php
    use App\Support\Money;
    use App\Models\RentPayment;
    $l = $payment->lease;
    $rows = [
        __('Received from') => $l->tenant->name,
        __('For') => $l->unit->path(' · '),
        __('Lease number') => $l->number,
        __('Payment') => __('Payment :n of :total', ['n' => $payment->sequence, 'total' => $l->cheque_count]),
        __('Received on') => $payment->paid_on?->translatedFormat('j M Y'),
        __('Method') => __(RentPayment::METHODS[$payment->method] ?? $payment->method).($payment->cheque_number ? ' · #'.$payment->cheque_number : ''),
    ];
@endphp
<x-portal.print :title="__('Payment receipt')" :account="$l->account">
    <p class="num mt-6 text-sm text-ink-soft">{{ __('Receipt no.') }} RCP-{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</p>
    <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-4 sm:grid-cols-2">
        @foreach ($rows as $k => $v)
            <div><dt class="text-sm text-ink-soft">{{ $k }}</dt><dd class="num text-[15px] font-semibold">{{ $v }}</dd></div>
        @endforeach
    </dl>
    <div class="num mt-8 space-y-2 border-t border-line pt-5 text-[15px]">
        <div class="flex justify-between"><span>{{ __('Rent') }}</span><span>{{ Money::format($payment->amount) }}</span></div>
        @if ((float) $payment->vat_amount > 0)
            <div class="flex justify-between"><span>{{ __('5% VAT') }}</span><span>{{ Money::format($payment->vat_amount) }}</span></div>
        @endif
        <div class="flex justify-between border-t border-line pt-3 text-lg font-semibold"><span>{{ __('Total received') }}</span><span>{{ Money::format($payment->total) }}</span></div>
    </div>
</x-portal.print>
