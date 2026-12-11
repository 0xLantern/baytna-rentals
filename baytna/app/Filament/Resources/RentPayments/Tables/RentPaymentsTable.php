<?php

namespace App\Filament\Resources\RentPayments\Tables;

use App\Filament\Support\PaymentActions;
use App\Models\RentPayment;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RentPaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('lease.tenant'))
            ->columns(PaymentActions::columns())
            ->filters([
                SelectFilter::make('status')->options(fn () => array_map('__', RentPayment::STATUSES)),
                SelectFilter::make('method')->options(fn () => array_map('__', RentPayment::METHODS)),
            ])
            ->defaultSort('due_date')
            ->recordActions([PaymentActions::group()]);
    }
}
