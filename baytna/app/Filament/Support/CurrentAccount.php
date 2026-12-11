<?php

namespace App\Filament\Support;

use App\Models\Account;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;

/** Explicit account scoping for relationship selects and widgets (defence in depth on top of Filament tenancy). */
class CurrentAccount
{
    public static function get(): Account
    {
        return Filament::getTenant();
    }

    public static function scope(): \Closure
    {
        return fn (Builder $query) => $query->where($query->qualifyColumn('account_id'), static::get()->getKey());
    }
}
