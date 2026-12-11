<?php

namespace App\Models\Concerns;

use App\Models\Account;
use App\Models\Unit;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToAccount
{
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Subscription rules for the landlord panel, enforced in one place for every form and action.
     * Only applies inside the panel (a current Filament account): tenant-portal views, card-payment
     * webhooks and seeders are never blocked, so money already paid is always recorded.
     */
    public static function bootBelongsToAccount(): void
    {
        $guard = function (Model $model) {
            $account = Filament::getTenant();
            if (! $account instanceof Account) {
                return;
            }

            if (! $account->canWrite()) {
                static::haltWith(__('Your account is read-only'), __('Your records are safe. Choose a plan to add or change anything.'));
            }

            $limit = $account->unitLimit();
            if ($model instanceof Unit && ! $model->exists && $limit !== null && $account->units()->count() >= $limit) {
                static::haltWith(__('Plan limit reached'), __('Your plan allows :limit units, rooms and beds. Upgrade your plan to add more.', ['limit' => $limit]));
            }
        };

        static::saving($guard);
        static::deleting($guard);
    }

    private static function haltWith(string $title, string $body): never
    {
        Notification::make()->title($title)->body($body)->danger()->send();

        throw new Halt;
    }
}
