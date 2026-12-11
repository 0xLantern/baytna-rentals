@php
    use App\Support\Money;
    use App\Models\RentPayment;
    $pill = [
        'pending' => 'bg-slate-100 text-slate-700',
        'deposited' => 'bg-sky-50 text-sky-800',
        'cleared' => 'bg-success-soft text-success',
        'bounced' => 'bg-danger-soft text-danger',
        'cancelled' => 'bg-slate-100 text-slate-600',
    ];
@endphp
<x-portal.layout :title="__('Payments')" active="payments">
    <x-slot:header>
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Payments') }}</h1>
        <p class="mt-1 text-[15px] text-teal-50">{{ __('Every cheque and payment on your lease.') }}</p>
    </x-slot:header>

    @forelse ($leases as $lease)
        @php
            $paid = $lease->payments->where('status', 'cleared')->sum(fn ($p) => $p->total);
            $all = $lease->payments->where('status', '!=', 'cancelled')->sum(fn ($p) => $p->total);
            $unit = $lease->unit;
        @endphp
        <section class="mb-6" aria-labelledby="lease-{{ $lease->id }}">
            <div class="card p-4">
                <h2 id="lease-{{ $lease->id }}" class="text-[16px] font-semibold">
                    {{ collect([$unit->property?->name, $unit->name ?: $unit->code])->filter()->implode(' · ') }}
                </h2>
                <p class="num mt-0.5 text-sm text-ink-soft">
                    <bdi>{{ $lease->number }}</bdi> · <bdi>{{ $lease->start_date->translatedFormat('j M Y') }}</bdi> – <bdi>{{ $lease->end_date->translatedFormat('j M Y') }}</bdi>
                </p>
                <div class="mt-3 flex items-end justify-between gap-3">
                    <p class="text-sm text-ink-soft">{{ __('Paid') }}<br><span class="num text-[17px] font-semibold text-ink">{{ Money::format($paid) }}</span></p>
                    <p class="text-end text-sm text-ink-soft">{{ __('Total') }}<br><span class="num text-[17px] font-semibold text-ink">{{ Money::format($all) }}</span></p>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ __(':percent% paid', ['percent' => $all > 0 ? round($paid / $all * 100) : 0]) }}">
                    <div class="h-full rounded-full bg-brand" style="width: {{ $all > 0 ? round($paid / $all * 100) : 0 }}%"></div>
                </div>
            </div>

            <ol class="card mt-2.5 divide-y divide-line">
                @foreach ($lease->payments as $p)
                    @php
                        $sub = $p->submissions->first();
                        $canSend = in_array($p->status, ['pending', 'bounced']) && $sub?->status !== 'pending' && $lease->status === 'active';
                    @endphp
                    <li class="p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="num text-[15px] font-semibold">{{ $p->due_date->translatedFormat('j M Y') }}</p>
                                <p class="num mt-0.5 text-sm text-ink-soft">
                                    {{ __(RentPayment::METHODS[$p->method] ?? $p->method) }}@if ($p->cheque_number) · #{{ $p->cheque_number }}@endif
                                </p>
                            </div>
                            <div class="shrink-0 text-end">
                                <p class="num text-[15px] font-semibold">{{ Money::format($p->total) }}</p>
                                <span class="pill mt-1 {{ $pill[$p->status] ?? '' }}">{{ __(RentPayment::STATUSES[$p->status] ?? $p->status) }}</span>
                            </div>
                        </div>

                        @if ($sub && in_array($p->status, ['pending', 'bounced', 'deposited']))
                            <p class="mt-2 text-sm {{ $sub->status === 'rejected' ? 'text-danger' : 'text-warning' }}">
                                {{ $sub->status === 'rejected' ? __('Proof not accepted').($sub->review_note ? ': '.$sub->review_note : '') : __('Proof sent :date, being checked', ['date' => $sub->created_at->translatedFormat('j M')]) }}
                            </p>
                        @endif

                        <div class="mt-2 flex flex-wrap gap-2">
                            @if ($canSend)
                                <x-portal.card-button :payment="$p" primary />
                                <a href="{{ route('portal.payments.proof', $p) }}" class="btn btn-quiet min-h-11 text-sm">{{ __('Send proof of payment') }}</a>
                            @endif
                            @if ($p->status === 'cleared')
                                <a href="{{ route('portal.documents.receipt', $p) }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-brand hover:underline">
                                    <x-heroicon-m-document-text class="size-4" aria-hidden="true" /> {{ __('Receipt') }}
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @empty
        <p class="card p-5 text-[15px] text-ink-soft">{{ __('No payments yet.') }}</p>
    @endforelse
</x-portal.layout>
