<?php

namespace App\Filament\Resources\Leases\Tables;

use App\Models\Lease;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LeasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['tenant', 'unit.property', 'unit.parent']))
            ->columns([
                TextColumn::make('number')->searchable()->sortable()->weight('medium'),
                TextColumn::make('tenant.name')->label('Tenant')->searchable(),
                TextColumn::make('unit.label')->label('Unit'),
                TextColumn::make('end_date')->label('Term')->sortable()
                    ->formatStateUsing(fn (Lease $r) => $r->start_date->translatedFormat('d M Y').' – '.$r->end_date->translatedFormat('d M Y'))
                    ->description(fn (Lease $r) => $r->status === 'active' && $r->end_date->isBefore(now()->addDays(90))
                        ? __('Ends in :days days', ['days' => (int) now()->diffInDays($r->end_date)]) : null),
                TextColumn::make('annual_rent')->money('AED', locale: fn () => \App\Support\Money::locale())->sortable(),
                TextColumn::make('cheque_count')->label('Cheques'),
                TextColumn::make('ejari_number')->label('Ejari')->placeholder(__('Missing'))->toggleable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => __(Lease::STATUSES[$state] ?? $state))
                    ->color(fn ($state) => ['active' => 'success', 'draft' => 'gray', 'ended' => 'warning'][$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->options(fn () => array_map('__', Lease::STATUSES)),
                Filter::make('ending_soon')->label('Ending within 90 days')
                    ->query(fn ($query) => $query->where('status', 'active')->whereDate('end_date', '<=', now()->addDays(90))),
                Filter::make('no_ejari')->label('Missing Ejari')
                    ->query(fn ($query) => $query->where('status', 'active')->whereNull('ejari_number')),
            ])
            ->defaultSort('end_date')
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
