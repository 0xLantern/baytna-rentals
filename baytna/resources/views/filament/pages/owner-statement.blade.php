{{-- Inline styles: Filament's compiled CSS has no custom Tailwind classes without a theme build. --}}
<x-filament-panels::page>
    <x-filament::section>
        <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
            <label style="display:grid;gap:.25rem;font-size:.875rem;font-weight:500">
                {{ __('Owner') }}
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="ownerId">
                        @forelse ($this->owners as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @empty
                            <option value="">{{ __('No owners yet') }}</option>
                        @endforelse
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </label>
            <label style="display:grid;gap:.25rem;font-size:.875rem;font-weight:500">
                {{ __('From') }}
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model.live="from" />
                </x-filament::input.wrapper>
            </label>
            <label style="display:grid;gap:.25rem;font-size:.875rem;font-weight:500">
                {{ __('To') }}
                <x-filament::input.wrapper>
                    <x-filament::input type="date" wire:model.live="to" />
                </x-filament::input.wrapper>
            </label>
        </div>
    </x-filament::section>

    @if (! $this->owner)
        <x-filament::section>
            {{ __('Add an owner under Portfolio → Owners and link their properties to see a statement.') }}
        </x-filament::section>
    @else
        @php
            $rows = $this->rows;
            $th = 'padding:.6rem .75rem;text-align:right;font-weight:500;color:#6b7280;border-bottom:1px solid rgba(127,127,127,.25)';
            $td = 'padding:.6rem .75rem;text-align:right;border-bottom:1px solid rgba(127,127,127,.12);font-variant-numeric:tabular-nums';
        @endphp
        <x-filament::section :heading="$this->owner->name.' — '.__(':from to :to', ['from' => \Illuminate\Support\Carbon::parse($from)->translatedFormat('d M Y'), 'to' => \Illuminate\Support\Carbon::parse($to)->translatedFormat('d M Y')])"
            :description="__('Commission :percent% of rent received. Amounts in AED, excluding VAT.', ['percent' => $this->owner->commission_percent])">
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;font-size:.875rem">
                    <thead>
                        <tr>
                            <th style="{{ $th }};text-align:left">{{ __('Property') }}</th>
                            <th style="{{ $th }}">{{ __('Rent received') }}</th>
                            <th style="{{ $th }}">{{ __('Expenses') }}</th>
                            <th style="{{ $th }}">{{ __('Commission') }}</th>
                            <th style="{{ $th }}">{{ __('Due to owner') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td style="{{ $td }};text-align:left">{{ $row['property'] }}</td>
                                <td style="{{ $td }}">{{ number_format($row['collected'], 2) }}</td>
                                <td style="{{ $td }}">{{ number_format($row['expenses'], 2) }}</td>
                                <td style="{{ $td }}">{{ number_format($row['commission'], 2) }}</td>
                                <td style="{{ $td }}">{{ number_format($row['net'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="padding:1rem .75rem;color:#6b7280">{{ __('This owner has no properties yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                    @if ($rows->isNotEmpty())
                        <tfoot>
                            <tr style="font-weight:600">
                                <td style="{{ $td }};text-align:left;border:0">{{ __('Total') }}</td>
                                <td style="{{ $td }};border:0">{{ number_format($rows->sum('collected'), 2) }}</td>
                                <td style="{{ $td }};border:0">{{ number_format($rows->sum('expenses'), 2) }}</td>
                                <td style="{{ $td }};border:0">{{ number_format($rows->sum('commission'), 2) }}</td>
                                <td style="{{ $td }};border:0">{{ number_format($rows->sum('net'), 2) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
