@php
    use App\Support\Money;
    $unit = $lease?->unit;
    $place = $unit ? collect([$unit->property?->name, $unit->parent?->name ?: $unit->parent?->code, $unit->name ?: $unit->code])->filter()->implode(' · ') : null;
    $tones = [
        'danger' => ['dot' => 'bg-danger-dot', 'word' => __('Urgent'), 'text' => 'text-danger'],
        'warning' => ['dot' => 'bg-warning-dot', 'word' => __('Soon'), 'text' => 'text-warning'],
    ];
@endphp
<x-portal.layout :title="__('Home')" active="home" :deep="$items->isNotEmpty()">
    <x-slot:header>
        <h1 class="text-2xl font-semibold tracking-tight text-balance">{{ __('Hi :name', ['name' => \Illuminate\Support\Str::of($tenant->name)->before(' ')]) }}</h1>
        @if ($place)
            <p class="mt-1 text-[15px] text-teal-50">{{ $place }}</p>
        @endif
    </x-slot:header>

    <section aria-labelledby="needs-you">
        @if ($items->isNotEmpty())
            <h2 id="needs-you" class="mb-2.5 flex items-center gap-2 px-1 text-base font-semibold text-white">
                {{ __('Needs you') }}
                <span class="pill num bg-white text-danger">{{ $items->count() }}</span>
            </h2>
            <ul class="space-y-2.5">
                @foreach ($items as $item)
                    @php $t = $tones[$item['tone']]; @endphp
                    <li class="card flex gap-3 p-4">
                        <span class="mt-[7px] size-2.5 shrink-0 rounded-full {{ $t['dot'] }}" aria-hidden="true"></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[16px] font-semibold leading-snug">
                                <span class="sr-only">{{ $t['word'] }}: </span>{{ $item['title'] }}
                            </p>
                            <p class="num mt-1 text-[15px] leading-relaxed text-ink-soft">{{ $item['detail'] }}</p>
                            @if ($item['url'])
                                @php $card = isset($item['payment']) && \App\Payments\CardPayments::payable($item['payment']); @endphp
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @if ($card)
                                        <x-portal.card-button :payment="$item['payment']" primary />
                                    @endif
                                    <a href="{{ $item['url'] }}" class="btn {{ $card ? 'btn-quiet' : 'btn-primary' }}">
                                        {{ $item['action'] }}
                                        <x-heroicon-m-arrow-right class="size-4 rtl:-scale-x-100" aria-hidden="true" />
                                    </a>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="card flex items-center gap-4 p-5">
                <span class="grid size-12 shrink-0 place-items-center rounded-full bg-brand-soft text-brand">
                    <x-heroicon-s-check class="size-6" aria-hidden="true" />
                </span>
                <div>
                    <h2 id="needs-you" class="text-[17px] font-semibold">{{ __('Nothing needs you') }}</h2>
                    <p class="num mt-0.5 text-[15px] text-ink-soft">
                        @if ($next)
                            {{ __('Next payment :date', ['date' => $next->due_date->translatedFormat('j M')]) }} · {{ Money::format($next->total) }}
                        @else
                            {{ __('You are all paid up.') }}
                        @endif
                    </p>
                </div>
            </div>
        @endif
    </section>

    @if ($lease)
        <section aria-labelledby="coming-up" class="mt-7">
            <h2 id="coming-up" class="mb-2.5 px-1 text-base font-semibold">{{ __('Coming up') }}</h2>
            <dl class="card divide-y divide-line px-4 text-[15px]">
                @if ($waiting)
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="text-ink-soft">{{ __('Payment proof') }}</dt>
                        <dd><span class="pill bg-warning-soft text-warning">{{ trans_choice('{1} 1 being checked|[2,*] :count being checked', $waiting, ['count' => $waiting]) }}</span></dd>
                    </div>
                @endif
                @if ($next)
                    <div class="flex items-center justify-between gap-4 py-3.5">
                        <dt class="text-ink-soft">{{ __('Next payment') }} · <bdi>{{ $next->due_date->translatedFormat('j M Y') }}</bdi></dt>
                        <dd class="num font-semibold">{{ Money::format($next->total) }}</dd>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-4 py-3.5">
                    <dt class="text-ink-soft">{{ __('Lease ends') }}</dt>
                    <dd class="num">{{ $lease->end_date->translatedFormat('j M Y') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3.5">
                    <dt class="text-ink-soft">{{ __('Ejari') }}</dt>
                    <dd class="num">{{ $lease->ejari_number ?: __('Not registered yet') }}</dd>
                </div>
            </dl>
            <a href="{{ route('portal.payments') }}" class="mt-3 inline-flex min-h-11 items-center gap-1 px-1 text-[15px] font-semibold text-brand underline-offset-4 hover:underline">
                {{ __('See all payments') }}
                <x-heroicon-m-chevron-right class="size-4 rtl:-scale-x-100" aria-hidden="true" />
            </a>
        </section>
    @else
        <p class="card mt-6 p-5 text-[15px] text-ink-soft">{{ __('You have no active lease. Contact your landlord if this looks wrong.') }}</p>
    @endif
</x-portal.layout>
