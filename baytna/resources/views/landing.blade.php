@php
    use App\Http\Middleware\SetLocale;
    use App\Support\Money;
    use Illuminate\Support\Number;

    $rtl = app()->getLocale() === 'ar';
    $other = $rtl ? 'en' : 'ar';
    $aed = fn ($n) => Number::currency($n, in: 'AED', locale: Money::locale(), precision: 0);

    // Sample flat for the cut-through. Cheque states: c cleared, d deposited, b bounced, s due soon, p pending.
    $rooms = [
        ['label' => __('Room').' A', 'area' => 'sm:col-span-3', 'beds' => [
            ['id' => 'ramesh', 'name' => 'Ramesh', 'spot' => __('Bed').' 1', 'cheques' => 'ccccpp', 'state' => 'cleared'],
            ['id' => 'joel', 'name' => 'Joel', 'spot' => __('Bed').' 2', 'cheques' => 'cccspp', 'state' => 'due'],
        ]],
        ['label' => __('Room').' B', 'area' => 'sm:col-span-3', 'beds' => [
            ['id' => 'ana', 'name' => 'Ana', 'spot' => __('Bed').' 1', 'cheques' => 'ccbppp', 'state' => 'bounced'],
            ['id' => null, 'spot' => __('Bed').' 2'],
        ]],
        ['label' => __('Partition').' 1', 'area' => 'sm:col-span-2', 'beds' => [
            ['id' => 'mohammed', 'name' => 'Mohammed', 'spot' => null, 'cheques' => 'ccccpp', 'state' => 'cleared'],
        ]],
        ['label' => __('Partition').' 2', 'area' => 'sm:col-span-2', 'beds' => [
            ['id' => 'priya', 'name' => 'Priya', 'spot' => null, 'cheques' => 'cccdpp', 'state' => 'deposited'],
        ]],
    ];
    $records = 1 + count($rooms) + collect($rooms)->sum(fn ($r) => count(array_filter($r['beds'], fn ($b) => $b['spot'] !== null)));
    $tenants = collect($rooms)->flatMap(fn ($r) => collect($r['beds'])->filter(fn ($b) => $b['id'])->map(fn ($b) => $b + ['room' => $r['label']]));
    $selected = 'ana';
    $rent = 850;

    $states = [
        'cleared' => [__('Cleared'), 'bg-success-soft text-success', 'bg-success'],
        'deposited' => [__('Deposited'), 'bg-sky-50 text-sky-800', 'bg-sky-600'],
        'bounced' => [__('Bounced'), 'bg-danger-soft text-danger', 'bg-danger-dot'],
        'due' => [__('Due in 3 days'), 'bg-warning-soft text-warning', 'bg-warning-dot'],
    ];
    $cheque = [
        'c' => [__('Cleared'), 'border-success/30 bg-success-soft text-success'],
        'd' => [__('Deposited'), 'border-sky-200 bg-sky-50 text-sky-800'],
        'b' => [__('Bounced'), 'border-danger/30 bg-danger-soft text-danger'],
        's' => [__('Due'), 'border-warning-dot/50 bg-warning-soft text-warning'],
        'p' => [__('Pending'), 'border-line bg-white text-ink-soft'],
    ];

    $plans = config('plans.plans');
    $planFor = [
        'starter' => __('For an owner with a few flats or a shared villa.'),
        'growth' => __('For a building, or flats let room by room and bed by bed.'),
        'portfolio' => __('For property management companies with many owners.'),
    ];
    $trial = config('plans.trial_days');
    $annualMonths = config('plans.annual_months');
    $whatsapp = \App\Support\WhatsApp::link(config('services.whatsapp.sales'), __('Hello, I would like to know more about :app.', ['app' => config('app.name')]));
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <meta name="description" content="{{ __('Rental management for Dubai landlords: post-dated cheques, Ejari, rooms, partitions and bed spaces, and a tenant portal in English and Arabic.') }}">
    <title>{{ config('app.name') }} · {{ __('Rental management for Dubai landlords') }}</title>
    @vite('resources/css/portal.css')
    <style>
        @media (prefers-reduced-motion: no-preference) {
            [data-bed-detail]:not([hidden]) { animation: bed-in 260ms cubic-bezier(0.16, 1, 0.3, 1); }
            @keyframes bed-in { from { opacity: 0; transform: translateY(6px); } }
        }
    </style>
</head>
<body class="min-h-dvh">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">{{ __('Skip to content') }}</a>

    <header class="bg-brand text-white">
        <nav class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-4 pt-3 sm:px-6" aria-label="{{ __('Main') }}">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center text-lg font-semibold tracking-tight">{{ config('app.name') }}</a>
            <div class="flex items-center gap-0.5 text-sm font-medium">
                <a href="#pricing" class="hidden min-h-11 items-center rounded-lg px-3 text-white/90 hover:bg-white/10 sm:inline-flex">{{ __('Pricing') }}</a>
                <a href="{{ route('locale.switch', $other) }}" lang="{{ $other }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-white/90 hover:bg-white/10">{{ SetLocale::LOCALES[$other] }}</a>
                @auth
                    <a href="/app" class="inline-flex min-h-11 items-center rounded-lg px-3 text-white hover:bg-white/10">{{ __('Open your account') }}</a>
                @else
                    <a href="/app/login" class="inline-flex min-h-11 items-center rounded-lg px-3 text-white hover:bg-white/10">{{ __('Sign in') }}</a>
                @endauth
            </div>
        </nav>

        <div class="mx-auto grid max-w-6xl items-start gap-x-12 gap-y-10 px-4 pt-10 pb-10 sm:px-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:pt-16 lg:pb-14">
            <div class="max-w-xl lg:pt-8">
                <h1 class="text-[2.25rem] leading-[1.1] font-semibold tracking-[-0.03em] text-balance sm:text-5xl">{{ __('Rent out the flat, the room, or the bed.') }}</h1>
                <p class="mt-5 text-lg leading-relaxed text-teal-50">{{ __('Baytna keeps every lease, post-dated cheque and tenant in Dubai in one place, down to the last bed space. Your tenants see what they owe on their phone, in English or Arabic.') }}</p>
                <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-3">
                    <a href="/app/register" class="btn min-h-12 bg-white px-5 text-base text-brand-strong hover:bg-brand-tint">
                        {{ __('Start your :days-day free trial', ['days' => $trial]) }}
                        <x-heroicon-m-arrow-right class="size-5 rtl:-scale-x-100" aria-hidden="true" />
                    </a>
                    <span class="text-sm text-teal-50">{{ __('No card needed.') }}</span>
                </div>
            </div>

            {{-- The cut-through of one sample flat; overhangs the band like portal cards do. --}}
            <section class="card relative z-10 -mb-24 p-4 text-ink sm:p-6" aria-labelledby="flat-title">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="flat-title" class="text-base font-semibold">{{ __('Flat') }} <bdi class="num">1204</bdi> · {{ __('Marina tower') }}</h2>
                    <span class="pill bg-slate-100 text-slate-600">{{ __('Sample') }}</span>
                </div>
                <p class="mt-1 text-sm text-ink-soft">{{ __('One flat, four lettable spaces, five tenants. Tap a tenant.') }}</p>

                {{-- Plan: thick outer wall, hairline inner walls. --}}
                <div class="mt-4 grid grid-cols-1 gap-px overflow-hidden rounded-lg border-[3px] border-ink bg-slate-300 sm:grid-cols-6">
                    @foreach ($rooms as $room)
                        <div class="bg-brand-tint p-2.5 {{ $room['area'] }}">
                            <p class="mb-2 text-xs font-semibold tracking-wide text-brand-strong uppercase">{{ $room['label'] }}</p>
                            <div class="grid gap-2 {{ count($room['beds']) > 1 ? 'grid-cols-2' : '' }}">
                                @foreach ($room['beds'] as $bed)
                                    @if ($bed['id'])
                                        @php [$word, $pill, $dot] = $states[$bed['state']]; @endphp
                                        <button type="button" data-bed="{{ $bed['id'] }}" aria-pressed="{{ $bed['id'] === $selected ? 'true' : 'false' }}" aria-controls="bed-detail"
                                                class="flex min-h-16 flex-col items-start justify-between rounded-lg border border-line bg-white p-2 text-start transition-shadow duration-150 hover:border-brand aria-pressed:border-brand aria-pressed:ring-2 aria-pressed:ring-brand">
                                            <span class="text-xs text-ink-soft">{{ $bed['spot'] ?? __('Partition') }}</span>
                                            <span class="text-[15px] font-semibold">{{ $bed['name'] }}</span>
                                            <span class="mt-1 inline-flex items-center gap-1.5 text-xs font-medium {{ explode(' ', $pill)[1] }}">
                                                <span class="size-2 rounded-full {{ $dot }}" aria-hidden="true"></span>{{ $word }}
                                            </span>
                                        </button>
                                    @else
                                        <div class="flex min-h-16 flex-col items-start justify-between rounded-lg border border-line bg-slate-50 p-2">
                                            <span class="text-xs text-ink-soft">{{ $bed['spot'] }}</span>
                                            <span class="text-[15px] font-semibold text-ink-soft">{{ __('Vacant') }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    <div class="flex items-center justify-center bg-white p-2.5 text-xs font-medium text-ink-soft sm:col-span-2">{{ __('Kitchen') }} · {{ __('Bath') }}</div>
                </div>

                {{-- Detail strip for the chosen tenant. --}}
                <div id="bed-detail" aria-live="polite" class="mt-4">
                    @foreach ($tenants as $t)
                        <div data-bed-detail="{{ $t['id'] }}" @if ($t['id'] !== $selected) hidden @endif class="rounded-lg border border-line p-3 sm:p-4">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                <p class="font-semibold">{{ $t['name'] }} <span class="font-normal text-ink-soft">· {{ $t['room'] }}{{ $t['spot'] ? ' · '.$t['spot'] : '' }}</span></p>
                                <p class="num text-sm text-ink-soft">{{ __(':amount a month · 6 cheques', ['amount' => $aed($rent)]) }}</p>
                            </div>
                            <ol class="mt-3 grid grid-cols-3 gap-1.5 sm:grid-cols-6">
                                @foreach (str_split($t['cheques']) as $i => $c)
                                    <li class="rounded-md border px-2 py-1.5 text-xs {{ $cheque[$c][1] }}">
                                        <span class="num block font-semibold">{{ __('Cheque') }} {{ $i + 1 }}</span>{{ $cheque[$c][0] }}
                                    </li>
                                @endforeach
                            </ol>
                            @if ($t['state'] === 'bounced')
                                <p class="mt-3 flex items-start gap-2 text-sm text-danger"><x-heroicon-m-exclamation-triangle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />{{ __('Cheque 3 bounced. A WhatsApp message asking :name for a replacement is ready to send.', ['name' => $t['name']]) }}</p>
                            @elseif ($t['state'] === 'due')
                                <p class="mt-3 flex items-start gap-2 text-sm text-warning"><x-heroicon-m-clock class="mt-0.5 size-4 shrink-0" aria-hidden="true" />{{ __('Cheque 4 is due in 3 days. :name sees it at the top of the tenant portal.', ['name' => $t['name']]) }}</p>
                            @elseif ($t['state'] === 'deposited')
                                <p class="mt-3 flex items-start gap-2 text-sm text-sky-800"><x-heroicon-m-building-library class="mt-0.5 size-4 shrink-0" aria-hidden="true" />{{ __('Cheque 4 is at the bank. Mark it cleared when the money arrives.') }}</p>
                            @else
                                <p class="mt-3 flex items-start gap-2 text-sm text-success"><x-heroicon-m-check-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" />{{ __('Paid up. Nothing to chase.') }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </header>

    <main id="main">
        {{-- What Dubai renting needs --}}
        <section class="mx-auto max-w-6xl px-4 pt-40 sm:px-6" aria-labelledby="dubai-title">
            <h2 id="dubai-title" class="max-w-2xl text-3xl leading-tight font-semibold tracking-tight text-balance">{{ __('Made for how renting works in Dubai') }}</h2>

            <div class="mt-12 grid gap-x-12 gap-y-14 lg:grid-cols-3">
                <div>
                    <div class="card flex flex-col gap-1.5 p-3" aria-hidden="true">
                        @foreach ([['c', '01/01'], ['d', '01/04'], ['b', '01/07'], ['p', '01/10']] as $i => [$c, $date])
                            <div class="flex items-center justify-between rounded-md border px-3 py-2 text-sm {{ $cheque[$c][1] }}">
                                <span class="num font-semibold">{{ __('Cheque') }} {{ $i + 1 }} · <bdi>{{ $date }}</bdi></span><span>{{ $cheque[$c][0] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <h3 class="mt-6 text-lg font-semibold">{{ __('Post-dated cheques, one by one') }}</h3>
                    <p class="mt-2 leading-relaxed text-ink-soft">{{ __('Set 1 to 12 cheques when you sign the lease. Mark each one deposited, cleared or bounced, and record the replacement. The dashboard shows what to bank this week.') }}</p>
                </div>

                <div>
                    <div class="card mx-auto max-w-72 overflow-hidden" aria-hidden="true">
                        <div class="bg-brand px-4 pt-3 pb-6 text-white"><p class="text-xs text-teal-50">{{ config('app.name') }}</p><p class="mt-1 font-semibold">{{ __('Hi :name', ['name' => 'Joel']) }}</p></div>
                        <div class="-mt-3 px-3 pb-3">
                            <div class="rounded-lg bg-white p-3 shadow-[var(--shadow-card)]">
                                <p class="flex items-center gap-2 text-sm font-semibold"><span class="size-2 rounded-full bg-warning-dot"></span>{{ __('Cheque 4 due in 3 days') }}</p>
                                <p class="num mt-1 text-sm text-ink-soft">{{ $aed($rent) }}</p>
                                <p class="mt-2 rounded-md bg-brand py-2 text-center text-sm font-semibold text-white">{{ __('Send proof of payment') }}</p>
                            </div>
                        </div>
                    </div>
                    <h3 class="mt-6 text-lg font-semibold">{{ __('Tenants answer their own questions') }}</h3>
                    <p class="mt-2 leading-relaxed text-ink-soft">{{ __('Each tenant gets their own page on their phone: what they owe and when, proof of payment, repair requests with photos, and their receipts. Nothing they send changes your records until you approve it.') }}</p>
                </div>

                <div>
                    <div class="card p-3" aria-hidden="true">
                        <div class="ms-auto max-w-[85%] rounded-lg rounded-se-none bg-[#d9fdd3] p-3 text-sm leading-relaxed text-ink">
                            {{ __('Hello Ana, cheque 3 for :amount was returned by the bank. Please arrange a replacement. You can see your payments here:', ['amount' => $aed($rent)]) }}
                            <span class="text-brand underline">{{ parse_url(config('app.url'), PHP_URL_HOST) }}/portal</span>
                        </div>
                    </div>
                    <h3 class="mt-6 text-lg font-semibold">{{ __('WhatsApp reminders, written for you') }}</h3>
                    <p class="mt-2 leading-relaxed text-ink-soft">{{ __('Every day Baytna lists who to remind: rent due, a bounced cheque, proof approved, a lease ending. One tap opens WhatsApp with the message ready in the tenant\'s language. You press send.') }}</p>
                </div>
            </div>

            <dl class="mt-20 grid gap-x-12 gap-y-6 border-t border-line pt-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    [__('Ejari and VAT'), __('Ejari number on every lease; 5% VAT added on commercial leases.')],
                    [__('Card payments to you'), __('Tenants can pay by card. The money goes into your own Stripe account, never through us.')],
                    [__('Owner statements'), __('Managing for owners? Each owner gets a statement of rent in and expenses out.')],
                    [__('Expenses and repairs'), __('Log what each property costs and track repairs from report to done.')],
                    [__('English and Arabic'), __('Every screen, for you and your tenants, works in both, right to left in Arabic.')],
                    [__('Several businesses'), __('One login for every company or owner you work for, each with its own records.')],
                ] as [$term, $desc])
                    <div>
                        <dt class="font-semibold">{{ $term }}</dt>
                        <dd class="mt-1 leading-relaxed text-ink-soft">{{ $desc }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- Pricing --}}
        <section id="pricing" data-interval="month" class="group mt-24 scroll-mt-6 bg-white py-20 lg:py-24" aria-labelledby="pricing-title">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="max-w-2xl">
                    <h2 id="pricing-title" class="text-3xl leading-tight font-semibold tracking-tight">{{ __('Pay for the spaces you let') }}</h2>
                    <p class="mt-3 text-lg leading-relaxed text-ink-soft">{{ __('Every plan has every feature. Try it free for :days days, no card needed, then pick the plan that fits.', ['days' => $trial]) }}</p>
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <div class="inline-flex rounded-xl bg-ground p-1" role="group" aria-label="{{ __('Billing period') }}">
                        @foreach (['month' => __('Monthly'), 'year' => __('Yearly')] as $interval => $label)
                            <button type="button" data-interval-pick="{{ $interval }}" aria-pressed="{{ $interval === 'month' ? 'true' : 'false' }}"
                                    class="min-h-11 rounded-lg px-4 text-[15px] font-semibold text-ink-soft transition-colors duration-150 hover:text-ink aria-pressed:bg-white aria-pressed:text-ink aria-pressed:shadow-[var(--shadow-card)]">{{ $label }}</button>
                        @endforeach
                    </div>
                    <span class="pill bg-success-soft text-success">{{ __('Yearly: :months months free', ['months' => 12 - $annualMonths]) }}</span>
                </div>

                <div class="mt-10 grid gap-4 md:grid-cols-3">
                    @foreach ($plans as $key => $plan)
                        <div class="flex flex-col rounded-[var(--radius-card)] border p-6 {{ $key === 'growth' ? 'border-brand ring-1 ring-brand' : 'border-line' }}">
                            <h3 class="text-lg font-semibold">{{ __($plan['name']) }}</h3>
                            <p class="mt-1 min-h-12 text-sm leading-relaxed text-ink-soft">{{ $planFor[$key] ?? '' }}</p>
                            <p class="mt-5 flex items-baseline gap-1.5 group-data-[interval=year]:hidden">
                                <span class="num text-4xl font-semibold tracking-tight">{{ $aed($plan['price']) }}</span>
                                <span class="text-sm text-ink-soft">{{ __('a month') }}</span>
                            </p>
                            <p class="mt-5 hidden items-baseline gap-1.5 group-data-[interval=year]:flex">
                                <span class="num text-4xl font-semibold tracking-tight">{{ $aed($plan['price'] * $annualMonths) }}</span>
                                <span class="text-sm text-ink-soft">{{ __('a year') }}</span>
                            </p>
                            <p class="num hidden text-sm text-ink-soft group-data-[interval=year]:block">{{ __('Instead of :amount', ['amount' => $aed($plan['price'] * 12)]) }}</p>
                            <p class="mt-4 flex items-center gap-2 font-medium">
                                <x-heroicon-m-check class="size-5 text-brand" aria-hidden="true" />
                                @if ($plan['unit_limit'])
                                    {{ __('Up to :count units, rooms and beds', ['count' => $plan['unit_limit']]) }}
                                @else
                                    {{ __('Unlimited units, rooms and beds') }}
                                @endif
                            </p>
                            <a href="/app/register" class="btn mt-6 {{ $key === 'growth' ? 'btn-primary' : 'btn-quiet' }}">{{ __('Start free trial') }}</a>
                        </div>
                    @endforeach
                </div>

                <p class="mt-6 max-w-2xl text-sm leading-relaxed text-ink-soft">
                    {{ __('Every flat, room, partition and bed counts as one. Flat :flat above counts as :count.', ['flat' => '1204', 'count' => $records]) }}
                </p>
            </div>
        </section>

        {{-- Questions --}}
        <section class="mx-auto max-w-3xl px-4 py-20 sm:px-6 lg:py-24" aria-labelledby="faq-title">
            <h2 id="faq-title" class="text-3xl leading-tight font-semibold tracking-tight">{{ __('Questions landlords ask') }}</h2>
            <div class="mt-8 divide-y divide-line border-y border-line">
                @foreach ([
                    [__('What happens when the free trial ends?'), __('Pick a plan to keep adding and changing records. If you do not, your account becomes read-only: nothing is deleted, and you can still see everything.')],
                    [__('Do my tenants need to install an app?'), __('No. You invite them by email and they use the tenant portal in their phone\'s browser, in English or Arabic.')],
                    [__('Who pays the card fee when a tenant pays by card?'), __('You choose. By default the tenant pays a 3% card fee, shown before they pay. Set it to 0 to absorb it.')],
                    [__('Can I change plan or cancel?'), __('Yes, any time, from Plan and billing in your account. If you cancel, you keep full access until the end of the month or year you paid for.')],
                ] as [$q, $a])
                    <details class="group py-1">
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 font-semibold [&::-webkit-details-marker]:hidden">
                            {{ $q }}
                            <x-heroicon-m-chevron-down class="size-5 shrink-0 text-ink-soft transition-transform duration-200 group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <p class="pb-5 leading-relaxed text-ink-soft">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
            @if ($whatsapp)
                <p class="mt-6 text-ink-soft">
                    {{ __('Another question?') }}
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-brand hover:underline">
                        <x-heroicon-m-chat-bubble-left-right class="size-5" aria-hidden="true" />{{ __('Ask us on WhatsApp') }}
                    </a>
                </p>
            @endif
        </section>

        {{-- Close --}}
        <section class="bg-brand text-white">
            <div class="mx-auto flex max-w-6xl flex-col items-start gap-6 px-4 py-16 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
                <h2 class="max-w-xl text-3xl leading-tight font-semibold tracking-tight text-balance">{{ __('Put your first building in tonight.') }}</h2>
                <div class="flex flex-col items-start gap-2">
                    <a href="/app/register" class="btn min-h-12 bg-white px-5 text-base text-brand-strong hover:bg-brand-tint">
                        {{ __('Start your :days-day free trial', ['days' => $trial]) }}
                        <x-heroicon-m-arrow-right class="size-5 rtl:-scale-x-100" aria-hidden="true" />
                    </a>
                    <span class="text-sm text-teal-50">{{ __('No card needed.') }}</span>
                    @if ($whatsapp)
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="mt-2 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-white underline-offset-4 hover:underline">
                            <x-heroicon-m-chat-bubble-left-right class="size-5" aria-hidden="true" />{{ __('Questions first? Chat with us on WhatsApp') }}
                        </a>
                    @endif
                </div>
            </div>
        </section>
    </main>

    <footer class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-8 text-sm text-ink-soft sm:px-6">
        <p>© <span class="num">{{ now()->year }}</span> {{ config('app.name') }}</p>
        <div class="flex flex-wrap gap-x-5">
            <a href="/app/login" class="inline-flex min-h-11 items-center hover:text-brand hover:underline">{{ __('Landlord sign in') }}</a>
            <a href="{{ route('portal.login') }}" class="inline-flex min-h-11 items-center hover:text-brand hover:underline">{{ __('Tenant sign in') }}</a>
            @if ($whatsapp)
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center hover:text-brand hover:underline">WhatsApp</a>
            @endif
        </div>
    </footer>

    <script>
        document.querySelectorAll('[data-interval-pick]').forEach((button) => button.addEventListener('click', () => {
            document.getElementById('pricing').dataset.interval = button.dataset.intervalPick;
            document.querySelectorAll('[data-interval-pick]').forEach((b) => b.setAttribute('aria-pressed', b === button));
        }));
        document.querySelectorAll('[data-bed]').forEach((button) => button.addEventListener('click', () => {
            document.querySelectorAll('[data-bed]').forEach((b) => b.setAttribute('aria-pressed', b === button));
            document.querySelectorAll('[data-bed-detail]').forEach((d) => { d.hidden = d.dataset.bedDetail !== button.dataset.bed; });
        }));
    </script>
</body>
</html>
