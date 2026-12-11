<?php

namespace App\Filament\Resources\RentPayments\Schemas;

use App\Models\RentPayment;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

/** Edit cheque details only; status changes go through the row actions so the history stays honest. */
class RentPaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('method')->options(fn () => array_map('__', RentPayment::METHODS))->required(),
            DatePicker::make('due_date')->label('Cheque date / due date')->required(),
            TextInput::make('cheque_number'),
            TextInput::make('bank'),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }
}
