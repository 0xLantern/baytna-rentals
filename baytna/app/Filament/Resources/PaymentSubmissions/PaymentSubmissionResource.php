<?php

namespace App\Filament\Resources\PaymentSubmissions;

use App\Filament\Concerns\TranslatesResourceLabels;
use App\Filament\Resources\PaymentSubmissions\Pages\ListPaymentSubmissions;
use App\Filament\Resources\PaymentSubmissions\Tables\PaymentSubmissionsTable;
use App\Filament\Support\CurrentAccount;
use App\Models\PaymentSubmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Payment proof sent from the tenant portal, waiting for the landlord's approval. */
class PaymentSubmissionResource extends Resource
{
    use TranslatesResourceLabels;

    protected static ?string $model = PaymentSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|\UnitEnum|null $navigationGroup = 'Money';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Payment proofs';

    protected static ?string $modelLabel = 'payment proof';

    public static function getPluralModelLabel(): string
    {
        return __('payment proofs');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = CurrentAccount::get()->paymentSubmissions()->where('status', 'pending')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return PaymentSubmissionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentSubmissions::route('/'),
        ];
    }
}
