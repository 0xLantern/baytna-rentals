<?php

namespace App\Filament\Resources\Expenses\Tables;

use App\Models\Expense;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')->date('d M Y')->sortable(),
                TextColumn::make('description')->searchable(),
                TextColumn::make('category')->badge()->color('gray')->formatStateUsing(fn ($state) => __(Expense::CATEGORIES[$state] ?? $state)),
                TextColumn::make('property.name')->label('Property')->placeholder(__('General')),
                TextColumn::make('vendor')->placeholder(__('—')),
                TextColumn::make('amount')->money('AED', locale: fn () => \App\Support\Money::locale())->sortable()->summarize(Sum::make()->money('AED', locale: fn () => \App\Support\Money::locale())),
            ])
            ->filters([
                SelectFilter::make('category')->options(fn () => array_map('__', Expense::CATEGORIES)),
                SelectFilter::make('property')->relationship('property', 'name'),
            ])
            ->defaultSort('date', 'desc')
            ->recordActions([EditAction::make()]);
    }
}
