<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Filament\Support\CurrentAccount;
use App\Models\Expense;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('description')->required()->columnSpanFull(),
            TextInput::make('amount')->numeric()->prefix('AED')->required()->minValue(0),
            DatePicker::make('date')->default(today())->required(),
            Select::make('category')->options(fn () => array_map('__', Expense::CATEGORIES))->required(),
            Select::make('property_id')->label('Property (optional)')
                ->relationship('property', 'name', CurrentAccount::scope())->searchable()->preload(),
            TextInput::make('vendor')->label('Paid to'),
        ]);
    }
}
