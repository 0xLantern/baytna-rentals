<?php

namespace App\Filament\Widgets;

use App\Filament\Support\CurrentAccount;
use App\Filament\Support\PaymentActions;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ChequesDueSoon extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn () => __('Cheques to deposit and payments due (next 14 days, plus overdue and bounced)'))
            ->query(fn () => CurrentAccount::get()->rentPayments()->getQuery()
                ->with('lease.tenant')
                ->where(fn ($query) => $query
                    ->where(fn ($query) => $query->whereIn('status', ['pending', 'deposited'])->whereDate('due_date', '<=', today()->addDays(14)))
                    ->orWhere('status', 'bounced')))
            ->columns(PaymentActions::columns())
            ->defaultSort('due_date')
            ->recordActions([PaymentActions::group()])
            ->emptyStateHeading(__('Nothing due in the next 14 days'))
            ->paginated([5, 10, 25]);
    }
}
