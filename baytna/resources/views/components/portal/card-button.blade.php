@props(['payment', 'primary' => false])
@php
    use App\Support\Money;
    $account = $payment->account;
    $surcharge = $account->cardSurcharge($payment->total);
@endphp
@if (\App\Payments\CardPayments::payable($payment))
    <form method="POST" action="{{ route('portal.card', $payment) }}" {{ $attributes->merge(['class' => 'contents']) }}>
        @csrf
        <button type="submit" class="btn {{ $primary ? 'btn-primary' : 'btn-quiet' }} flex-col !gap-0 py-1.5 text-start leading-tight">
            <span class="flex items-center gap-2">
                <x-heroicon-o-credit-card class="size-5" aria-hidden="true" />
                {{ __('Pay :amount by card', ['amount' => Money::format($payment->total + $surcharge)]) }}
            </span>
            @if ($surcharge > 0)
                <span class="num text-xs font-medium opacity-80">{{ __('includes :fee card fee', ['fee' => Money::format($surcharge)]) }}</span>
            @endif
        </button>
    </form>
@endif
