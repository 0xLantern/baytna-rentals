<?php

namespace App\Filament\Resources\RentPayments\Pages;

use App\Filament\Resources\RentPayments\RentPaymentResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListRentPayments extends ListRecords
{
    protected static string $resource = RentPaymentResource::class;

    public function getTabs(): array
    {
        return [
            'upcoming' => Tab::make('Due in 30 days')
                ->modifyQueryUsing(fn ($query) => $query->whereIn('status', ['pending', 'deposited'])
                    ->whereBetween('due_date', [today(), today()->addDays(30)])),
            'overdue' => Tab::make('Overdue')->modifyQueryUsing(fn ($query) => $query->overdue()),
            'bounced' => Tab::make('Bounced')->modifyQueryUsing(fn ($query) => $query->where('status', 'bounced')),
            'deposited' => Tab::make('Deposited')->modifyQueryUsing(fn ($query) => $query->where('status', 'deposited')),
            'cleared' => Tab::make('Cleared')->modifyQueryUsing(fn ($query) => $query->where('status', 'cleared')),
            'all' => Tab::make('All'),
        ];
    }
}
