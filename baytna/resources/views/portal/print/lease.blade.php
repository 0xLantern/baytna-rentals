@php
    use App\Support\Money;
    use App\Models\RentPayment;
    $u = $lease->unit;
    $rows = [
        __('Tenant') => $lease->tenant->name,
        __('Unit') => $u->path(' · '),
        __('Lease number') => $lease->number,
        __('Ejari') => $lease->ejari_number ?: __('Not registered yet'),
        __('Term') => $lease->start_date->translatedFormat('j M Y').' – '.$lease->end_date->translatedFormat('j M Y'),
        __('Annual rent') => Money::format($lease->annual_rent).($lease->vat_applicable ? ' + '.__('5% VAT') : ''),
        __('Security deposit') => Money::format($lease->security_deposit),
        __('Paid in') => trans_choice('{1} 1 payment|[2,*] :count payments', $lease->cheque_count, ['count' => $lease->cheque_count]),
    ];
@endphp
<x-portal.print :title="__('Lease summary')" :account="$lease->account">
    <dl class="mt-6 grid grid-cols-1 gap-x-8 gap-y-4 sm:grid-cols-2">
        @foreach ($rows as $k => $v)
            <div><dt class="text-sm text-ink-soft">{{ $k }}</dt><dd class="num text-[15px] font-semibold">{{ $v }}</dd></div>
        @endforeach
    </dl>

    <h2 class="mt-8 text-base font-semibold">{{ __('Payment schedule') }}</h2>
    <table class="num mt-3 w-full text-[15px]">
        <thead>
            <tr class="border-b border-line text-start text-sm text-ink-soft">
                <th class="py-2 text-start font-medium">#</th>
                <th class="py-2 text-start font-medium">{{ __('Due date') }}</th>
                <th class="py-2 text-start font-medium">{{ __('Cheque no.') }}</th>
                <th class="py-2 text-end font-medium">{{ __('Amount') }}</th>
                <th class="py-2 text-end font-medium">{{ __('Status') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lease->payments->where('status', '!=', 'replaced') as $p)
                <tr class="border-b border-line/70">
                    <td class="py-2.5">{{ $p->sequence }}</td>
                    <td class="py-2.5">{{ $p->due_date->translatedFormat('j M Y') }}</td>
                    <td class="py-2.5">{{ $p->cheque_number ?: '—' }}</td>
                    <td class="py-2.5 text-end">{{ Money::format($p->total) }}</td>
                    <td class="py-2.5 text-end">{{ __(RentPayment::STATUSES[$p->status] ?? $p->status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="mt-6 text-sm text-ink-soft">{{ __('This summary is for your records. The signed tenancy contract and Ejari certificate are the legal documents.') }}</p>
</x-portal.print>
