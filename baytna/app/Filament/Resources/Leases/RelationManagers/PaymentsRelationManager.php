<?php

namespace App\Filament\Resources\Leases\RelationManagers;

use App\Filament\Support\PaymentActions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('Cheque schedule');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('lease'))
            ->columns(PaymentActions::columns(withLease: false))
            ->paginated(false)
            ->recordActions([PaymentActions::group()]);
    }
}
