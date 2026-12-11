<?php

namespace App\Filament\Widgets;

use App\Filament\Support\CurrentAccount;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PortfolioStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $account = CurrentAccount::get();

        // Lettable = units with no children (a room split into beds lets the beds, not the room).
        $lettable = $account->units()->whereDoesntHave('children');
        $capacity = (int) (clone $lettable)->sum('capacity');
        $occupied = $account->leases()->where('status', 'active')->count();
        $occupancy = $capacity ? round($occupied / $capacity * 100) : 0;

        $collected = (float) $account->rentPayments()->where('status', 'cleared')
            ->whereBetween('paid_on', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw('COALESCE(SUM(amount + vat_amount), 0) as t')->value('t');

        $overdue = $account->rentPayments()->overdue();
        $overdueTotal = (float) (clone $overdue)->selectRaw('COALESCE(SUM(amount + vat_amount), 0) as t')->value('t');

        $noEjari = $account->leases()->where('status', 'active')->whereNull('ejari_number')->count();

        return [
            Stat::make(__('Occupancy'), $occupancy.'%')->description(__(':occupied of :capacity places let', ['occupied' => $occupied, 'capacity' => $capacity])),
            Stat::make(__('Collected this month'), \App\Support\Money::format($collected)),
            Stat::make(__('Overdue'), \App\Support\Money::format($overdueTotal))
                ->description(__(':count payments', ['count' => $overdue->count()]))->color($overdueTotal > 0 ? 'danger' : 'success'),
            Stat::make(__('Active leases without Ejari'), $noEjari)->color($noEjari ? 'warning' : 'success'),
        ];
    }
}
