@props(['title' => null, 'nav' => true, 'active' => null, 'deep' => false])
@php
    $rtl = app()->getLocale() === 'ar';
    $other = $rtl ? 'en' : 'ar';
    $tabs = [
        'home' => ['portal.home', __('Home'), 'heroicon-o-home'],
        'payments' => ['portal.payments', __('Payments'), 'heroicon-o-banknotes'],
        'repairs' => ['portal.repairs', __('Repairs'), 'heroicon-o-wrench-screwdriver'],
        'documents' => ['portal.documents', __('Documents'), 'heroicon-o-document-text'],
    ];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite('resources/css/portal.css')
</head>
<body class="min-h-dvh {{ $nav ? 'pb-[calc(76px+env(safe-area-inset-bottom))]' : '' }}">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">{{ __('Skip to content') }}</a>

    <header class="bg-brand text-white">
        <div class="mx-auto flex max-w-xl items-center justify-between px-5 pt-4">
            <span class="text-[15px] font-semibold tracking-tight">{{ config('app.name') }}</span>
            <div class="flex items-center gap-1">
                <a href="{{ route('locale.switch', $other) }}" lang="{{ $other }}"
                   class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-white/90 hover:bg-white/10">
                    {{ \App\Http\Middleware\SetLocale::LOCALES[$other] }}
                </a>
                @auth('tenant')
                    <form method="POST" action="{{ route('portal.logout') }}">
                        @csrf
                        <button class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-3 text-sm font-medium text-white/90 hover:bg-white/10">
                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-5 rtl:-scale-x-100" aria-hidden="true" />
                            <span class="sr-only sm:not-sr-only">{{ __('Sign out') }}</span>
                        </button>
                    </form>
                @endauth
            </div>
        </div>
        <div class="mx-auto max-w-xl px-5 pt-5 {{ $deep ? 'pb-16' : 'pb-9' }}">
            {{ $header ?? '' }}
        </div>
    </header>

    <main id="main" class="mx-auto max-w-xl px-4 {{ $deep ? '-mt-12' : '-mt-5' }}">
        @if (session('status'))
            <div role="status" class="card mb-4 flex items-start gap-3 border border-brand-soft bg-brand-tint p-4 text-[15px] text-brand-strong">
                <x-heroicon-o-check-circle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        {{ $slot }}
    </main>

    @if ($nav)
        <nav aria-label="{{ __('Main') }}" class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white pb-[env(safe-area-inset-bottom)]">
            <ul class="mx-auto grid max-w-xl grid-cols-4">
                @foreach ($tabs as $key => [$route, $label, $icon])
                    @php $on = $active === $key; @endphp
                    <li>
                        <a href="{{ route($route) }}" @if ($on) aria-current="page" @endif
                           class="flex min-h-[64px] flex-col items-center justify-center gap-1 text-xs font-medium {{ $on ? 'text-brand' : 'text-ink-soft hover:text-ink' }}">
                            <x-dynamic-component :component="$on ? str_replace('-o-', '-s-', $icon) : $icon" class="size-6" aria-hidden="true" />
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif
</body>
</html>
