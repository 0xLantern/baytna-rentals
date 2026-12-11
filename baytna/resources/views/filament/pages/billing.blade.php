{{-- Inline styles: Filament's compiled CSS has no custom Tailwind classes without a theme build. --}}
@php
    use App\Payments\Subscriptions;
    use App\Support\Money;
    $account = $this->account;
    $units = $account->units()->count();
    $current = $account->subscribed() ? $account->plan : null;
    $currentInterval = $account->billing_interval ?: 'month';
    $yearly = $this->interval === 'year';
@endphp
<x-filament-panels::page>
    <x-filament::section>
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem">
            <div>
                @if ($account->subscribed())
                    <x-filament::badge color="success">{{ __('Active') }}</x-filament::badge>
                    <p style="margin-top:.5rem;font-weight:600">{{ __(':plan plan', ['plan' => __(config("plans.plans.{$account->plan}.name") ?? '')]) }} · {{ $currentInterval === 'year' ? __('paid yearly') : __('paid monthly') }}</p>
                @elseif ($account->onTrial())
                    <x-filament::badge color="info">{{ __('Free trial') }}</x-filament::badge>
                    <p style="margin-top:.5rem;font-weight:600">{{ __(':days days left, until :date', ['days' => (int) ceil(now()->diffInDays($account->trial_ends_at)), 'date' => $account->trial_ends_at->translatedFormat('j M Y')]) }}</p>
                @else
                    <x-filament::badge color="danger">{{ __('Read-only') }}</x-filament::badge>
                    <p style="margin-top:.5rem;font-weight:600">
                        {{ $account->subscription_status ? __('Your last payment did not go through.') : __('Your free trial has ended.') }}
                        {{ __('Your records are safe. Choose a plan to add or change anything.') }}
                    </p>
                @endif
                <p style="margin-top:.25rem;font-size:.875rem;color:#6b7280">{{ __('You have :count units, rooms and beds.', ['count' => $units]) }}</p>
            </div>
            @if ($account->stripe_customer_id)
                <x-filament::button color="gray" outlined wire:click="manage" icon="heroicon-o-credit-card">{{ __('Card, invoices or cancel') }}</x-filament::button>
            @endif
        </div>
    </x-filament::section>

    @unless ($this->available())
        <x-filament::section>{{ __('Online subscription is not set up on this server yet.') }}</x-filament::section>
    @endunless

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.75rem">
        <x-filament::tabs>
            <x-filament::tabs.item :active="! $yearly" wire:click="$set('interval', 'month')">{{ __('Monthly') }}</x-filament::tabs.item>
            <x-filament::tabs.item :active="$yearly" wire:click="$set('interval', 'year')">{{ __('Yearly') }}</x-filament::tabs.item>
        </x-filament::tabs>
        <x-filament::badge color="success">{{ __('Yearly: :months months free', ['months' => 12 - config('plans.annual_months')]) }}</x-filament::badge>
    </div>

    <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(15rem,1fr))">
        @foreach (config('plans.plans') as $key => $plan)
            @php $tooSmall = $plan['unit_limit'] !== null && $units > $plan['unit_limit']; @endphp
            <x-filament::section wire:key="plan-{{ $key }}">
                <h2 style="font-size:1.125rem;font-weight:600">{{ __($plan['name']) }}</h2>
                <p style="margin-top:.5rem"><span style="font-size:1.75rem;font-weight:700;font-variant-numeric:tabular-nums">{{ Money::format(Subscriptions::price($plan, $this->interval)) }}</span> <span style="color:#6b7280">{{ $yearly ? __('a year') : __('a month') }}</span></p>
                @if ($yearly)
                    <p style="font-size:.875rem;color:#6b7280">{{ __('Instead of :amount', ['amount' => Money::format($plan['price'] * 12)]) }}</p>
                @endif
                <p style="margin-top:.5rem;font-size:.875rem;color:#6b7280">
                    {{ $plan['unit_limit'] ? __('Up to :limit units, rooms and beds', ['limit' => $plan['unit_limit']]) : __('Unlimited units, rooms and beds') }}
                </p>
                <div style="margin-top:1rem">
                    @if ($current === $key && $currentInterval === $this->interval)
                        <x-filament::badge color="success">{{ __('Your plan') }}</x-filament::badge>
                    @elseif ($tooSmall)
                        <p style="font-size:.875rem;color:#b45309">{{ __('Too small for your :count units.', ['count' => $units]) }}</p>
                    @elseif ($this->available())
                        @php
                            $intervalChange = $current && $currentInterval !== $this->interval;
                            $confirm = ! $current ? null : ($intervalChange
                                ? __('Switch to :plan, paid :period, now? Stripe charges the new period today, minus what is left of your current one.', ['plan' => __($plan['name']), 'period' => $yearly ? __('yearly') : __('monthly')])
                                : __('Switch to :plan now? Stripe adjusts your next invoice for the difference.', ['plan' => __($plan['name'])]));
                        @endphp
                        <x-filament::button wire:click="subscribe('{{ $key }}')" wire:loading.attr="disabled" :wire:confirm="$confirm">
                            {{ ! $current ? __('Choose :plan', ['plan' => __($plan['name'])]) : ($current === $key ? ($yearly ? __('Switch to yearly') : __('Switch to monthly')) : __('Switch to this plan')) }}
                        </x-filament::button>
                    @endif
                </div>
            </x-filament::section>
        @endforeach
    </div>

    <p style="font-size:.875rem;color:#6b7280">{{ __('Paid by card through Stripe, monthly or yearly. Cancel any time; your plan then runs to the end of the period you paid for.') }}</p>
</x-filament-panels::page>
