<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Str;

/** Resource nav/model labels are declared in English and translated per request. */
trait TranslatesResourceLabels
{
    /** Read-only plan: hide "New" buttons (saving is blocked centrally in BelongsToAccount either way). */
    public static function canCreate(): bool
    {
        return \Filament\Facades\Filament::getTenant()?->canWrite() ?? true;
    }

    public static function getNavigationGroup(): ?string
    {
        return static::$navigationGroup ? __(static::$navigationGroup) : null;
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$navigationLabel);
    }

    public static function getModelLabel(): string
    {
        return __(static::$modelLabel);
    }

    public static function getPluralModelLabel(): string
    {
        return __(Str::plural(static::$modelLabel));
    }
}
