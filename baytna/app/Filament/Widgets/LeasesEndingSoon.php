<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leases\LeaseResource;
use App\Filament\Support\CurrentAccount;
use App\Models\Lease;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** RERA: renewal changes need 90 days' notice, so surface leases inside that window. */
class LeasesEndingSoon extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn () => __('Leases ending within 90 days'))
            ->query(fn () => CurrentAccount::get()->leases()->getQuery()
                ->with(['tenant', 'unit.property', 'unit.parent'])
                ->where('status', 'active')
                ->whereDate('end_date', '<=', today()->addDays(90)))
            ->columns([
                TextColumn::make('number'),
                TextColumn::make('tenant.name')->label('Tenant'),
                TextColumn::make('unit.label')->label('Unit'),
                TextColumn::make('end_date')->date('d M Y')
                    ->description(fn (Lease $r) => $r->end_date->isPast()
                        ? __('Ended :days days ago', ['days' => (int) $r->end_date->diffInDays(now())])
                        : __(':days days left', ['days' => (int) now()->diffInDays($r->end_date)])),
                TextColumn::make('annual_rent')->money('AED', locale: fn () => \App\Support\Money::locale()),
            ])
            ->defaultSort('end_date')
            ->recordActions([
                Action::make('open')->url(fn (Lease $r) => LeaseResource::getUrl('view', ['record' => $r])),
            ])
            ->emptyStateHeading(__('No leases ending in the next 90 days'))
            ->paginated([5, 10]);
    }
}
