<?php

namespace App\Filament\Resources\Units\Tables;

use App\Models\Unit;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UnitsTable
{
    /** [let, capacity]. A room split into beds is as full as its beds (one level deep). */
    private static function occupancy(Unit $r): array
    {
        return $r->children->isNotEmpty()
            ? [(int) $r->children->sum('active_leases_count'), (int) $r->children->sum('capacity')]
            : [(int) $r->active_leases_count, (int) $r->capacity];
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['property', 'parent.parent', 'children' => fn ($query) => $query->withCount('activeLeases')])
                ->withCount('activeLeases'))
            ->columns([
                TextColumn::make('property.name')->label('Property')->searchable()->sortable(),
                TextColumn::make('code')->label('Code')->searchable()->sortable()
                    ->description(fn (Unit $r) => $r->parent ? __('in :place', ['place' => $r->parent->name ?: $r->parent->code]) : null),
                TextColumn::make('kind')->formatStateUsing(fn ($state) => __(Unit::KINDS[$state] ?? $state))->badge()->color('gray'),
                TextColumn::make('annual_rent')->label('Annual rent')->money('AED', locale: fn () => \App\Support\Money::locale())->sortable(),
                TextColumn::make('occupancy')->label('Occupied')
                    ->state(fn (Unit $r) => implode(' / ', self::occupancy($r)))
                    ->description(fn (Unit $r) => $r->children->isNotEmpty() ? __('via :count :kind', ['count' => $r->children->count(), 'kind' => __(str(Unit::KINDS[$r->children->first()->kind] ?? 'place')->lower()->plural($r->children->count())->toString())]) : null)
                    ->badge()
                    ->color(function (Unit $r) {
                        [$let, $cap] = self::occupancy($r);

                        return match (true) {
                            $let === 0 => 'gray',
                            $let < $cap => 'warning',
                            default => 'success',
                        };
                    }),
                TextColumn::make('status')->formatStateUsing(fn ($state) => __(Unit::STATUSES[$state] ?? $state))
                    ->badge()->color(fn ($state) => $state === 'available' ? 'success' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('property')->relationship('property', 'name'),
                SelectFilter::make('kind')->options(fn () => array_map('__', Unit::KINDS)),
                SelectFilter::make('status')->options(fn () => array_map('__', Unit::STATUSES)),
            ])
            ->defaultSort('property_id')
            ->recordActions([EditAction::make()]);
    }
}
