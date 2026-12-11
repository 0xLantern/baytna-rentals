<?php

namespace App\Filament\Pages;

use App\Filament\Support\CurrentAccount;
use App\Models\Owner;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/** What a management company owes each owner: rent received, less expenses and commission. */
class OwnerStatement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $title = 'Owner statement';

    protected string $view = 'filament.pages.owner-statement';

    public ?string $ownerId = null;

    public string $from = '';

    public string $to = '';

    public static function getNavigationGroup(): ?string
    {
        return __('Reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('Owner statement');
    }

    public function getTitle(): string
    {
        return __('Owner statement');
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->endOfMonth()->toDateString();
        $this->ownerId = (string) CurrentAccount::get()->owners()->orderBy('name')->value('id');
    }

    public function getOwnersProperty(): Collection
    {
        return CurrentAccount::get()->owners()->orderBy('name')->pluck('name', 'id');
    }

    public function getOwnerProperty(): ?Owner
    {
        return $this->ownerId ? CurrentAccount::get()->owners()->find($this->ownerId) : null;
    }

    /** One row per property of the owner. */
    public function getRowsProperty(): Collection
    {
        $owner = $this->owner;
        if (! $owner) {
            return collect();
        }

        return $owner->properties()->orderBy('name')->get()->map(function ($property) use ($owner) {
            $collected = (float) CurrentAccount::get()->rentPayments()
                ->where('status', 'cleared')
                ->whereBetween('paid_on', [$this->from, $this->to])
                ->whereHas('lease.unit', fn ($query) => $query->where('property_id', $property->id))
                ->sum('amount'); // VAT is passed to the tax authority, not the owner

            $expenses = (float) $property->expenses()->whereBetween('date', [$this->from, $this->to])->sum('amount');
            $commission = round($collected * (float) $owner->commission_percent / 100, 2);

            return [
                'property' => $property->name,
                'collected' => $collected,
                'expenses' => $expenses,
                'commission' => $commission,
                'net' => $collected - $expenses - $commission,
            ];
        });
    }
}
