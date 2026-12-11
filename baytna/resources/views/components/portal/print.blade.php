@props(['title', 'account'])
@php $rtl = app()->getLocale() === 'ar'; @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite('resources/css/portal.css')
    <style>@media print { .no-print { display: none !important } body { background: #fff } .sheet { box-shadow: none; margin: 0; max-width: none } }</style>
</head>
<body class="bg-ground">
    <div class="no-print mx-auto flex max-w-2xl items-center justify-between gap-3 px-4 py-3">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('portal.documents') }}" class="inline-flex min-h-11 items-center gap-1 rounded-lg px-2 text-[15px] font-semibold text-brand hover:bg-brand-tint">
            <x-heroicon-m-chevron-left class="size-4 rtl:-scale-x-100" aria-hidden="true" /> {{ __('Back') }}
        </a>
        <button type="button" onclick="window.print()" class="btn btn-primary">
            <x-heroicon-o-printer class="size-5" aria-hidden="true" /> {{ __('Print or save as PDF') }}
        </button>
    </div>
    <main class="sheet card mx-auto mb-8 max-w-2xl p-6 sm:p-10">
        <header class="flex items-start justify-between gap-6 border-b border-line pb-5">
            <div>
                <p class="text-lg font-semibold">{{ $account->name }}</p>
                @if ($account->trn)<p class="num text-sm text-ink-soft">{{ __('VAT TRN') }} {{ $account->trn }}</p>@endif
                @if ($account->phone)<p class="num text-sm text-ink-soft" dir="ltr">{{ $account->phone }}</p>@endif
            </div>
            <h1 class="text-end text-xl font-semibold">{{ $title }}</h1>
        </header>
        {{ $slot }}
        <p class="mt-8 text-xs text-ink-soft">{{ __('Generated :date from the tenant portal.', ['date' => now()->translatedFormat('j M Y')]) }}</p>
    </main>
</body>
</html>
