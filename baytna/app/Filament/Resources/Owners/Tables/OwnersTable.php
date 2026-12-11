<?php

namespace App\Filament\Resources\Owners\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OwnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('properties_count')->counts('properties')->label('Properties'),
                TextColumn::make('commission_percent')->label('Commission')->suffix('%'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
