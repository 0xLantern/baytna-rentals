@php
    $account = \Filament\Facades\Filament::getTenant();
    $onBilling = request()->routeIs('filament.app.pages.billing');
@endphp
@if ($account instanceof \App\Models\Account && ! $account->subscribed() && ! $onBilling)
    @php
        $trial = $account->onTrial();
        $days = $trial ? (int) ceil(now()->diffInDays($account->trial_ends_at)) : 0;
    @endphp
    <div role="status" style="margin:1rem 1rem 0;padding:.75rem 1rem;border-radius:.75rem;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;font-size:.875rem;
        {{ $trial ? 'background:rgba(13,148,136,.08);border:1px solid rgba(13,148,136,.3)' : 'background:rgba(220,38,38,.08);border:1px solid rgba(220,38,38,.35)' }}">
        <span>
            @if ($trial)
                <strong>{{ __('Free trial') }}:</strong> {{ __(':days days left, until :date', ['days' => $days, 'date' => $account->trial_ends_at->translatedFormat('j M Y')]) }}
            @else
                <strong>{{ __('Your account is read-only') }}.</strong> {{ __('Your records are safe. Choose a plan to add or change anything.') }}
            @endif
        </span>
        <a href="{{ \App\Filament\Pages\Billing::getUrl() }}" style="font-weight:600;text-decoration:underline">{{ __('Choose a plan') }}</a>
    </div>
@endif
