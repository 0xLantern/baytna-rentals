<?php

namespace App\Filament\Resources\Properties\Tables;

use App\Models\Property;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PropertiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('type')->formatStateUsing(fn ($state) => __(Property::TYPES[$state] ?? $state))->badge(),
                TextColumn::make('community')->searchable(),
                TextColumn::make('owner.name')->label('Owner')->placeholder(__('—')),
                TextColumn::make('units_count')->counts('units')->label('Units'),
            ])
            ->filters([
                SelectFilter::make('type')->options(fn () => array_map('__', Property::TYPES)),
                SelectFilter::make('owner')->relationship('owner', 'name'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
