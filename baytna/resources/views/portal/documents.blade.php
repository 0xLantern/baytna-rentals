@php use App\Support\Money; @endphp
<x-portal.layout :title="__('Documents')" active="documents">
    <x-slot:header>
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Documents') }}</h1>
        <p class="mt-1 text-[15px] text-teal-50">{{ __('Open, print or save as PDF.') }}</p>
    </x-slot:header>

    @forelse ($leases as $lease)
        <section class="mb-6" aria-labelledby="doc-lease-{{ $lease->id }}">
            <ul class="card divide-y divide-line">
                <li class="px-4 pb-3 pt-4">
                    <h2 id="doc-lease-{{ $lease->id }}" class="text-base font-semibold">
                        {{ collect([$lease->unit->property?->name, $lease->unit->name ?: $lease->unit->code])->filter()->implode(' · ') }}
                    </h2>
                </li>
                <li>
                    <a href="{{ route('portal.documents.lease', $lease) }}" class="flex min-h-16 items-center gap-3 px-4 hover:bg-ground">
                        <x-heroicon-o-document-text class="size-6 shrink-0 text-brand" aria-hidden="true" />
                        <span class="min-w-0 flex-1">
                            <span class="block text-[15px] font-semibold">{{ __('Lease summary') }}</span>
                            <span class="num block text-sm text-ink-soft"><bdi>{{ $lease->number }}</bdi> · {{ $lease->start_date->translatedFormat('Y') }}</span>
                        </span>
                        <x-heroicon-m-chevron-right class="size-5 text-ink-soft rtl:-scale-x-100" aria-hidden="true" />
                    </a>
                </li>
                @foreach ($lease->payments as $p)
                    <li>
                        <a href="{{ route('portal.documents.receipt', $p) }}" class="flex min-h-16 items-center gap-3 px-4 hover:bg-ground">
                            <x-heroicon-o-receipt-percent class="size-6 shrink-0 text-brand" aria-hidden="true" />
                            <span class="min-w-0 flex-1">
                                <span class="block text-[15px] font-semibold">{{ __('Receipt') }} · <bdi>{{ $p->paid_on?->translatedFormat('j M Y') }}</bdi></span>
                                <span class="num block text-sm text-ink-soft">{{ Money::format($p->total) }}</span>
                            </span>
                            <x-heroicon-m-chevron-right class="size-5 text-ink-soft rtl:-scale-x-100" aria-hidden="true" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="card p-5 text-[15px] text-ink-soft">{{ __('No documents yet.') }}</p>
    @endforelse
</x-portal.layout>
