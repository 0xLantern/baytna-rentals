<?php

namespace App\Support;

use Illuminate\Support\Number;

/** AED amounts. Arabic uses the UAE locale so digits stay Western (45,000.00 د.إ), as is usual in the UAE. */
class Money
{
    public static function locale(?string $lang = null): string
    {
        return ($lang ?? app()->getLocale()) === 'ar' ? 'ar_AE' : 'en_AE';
    }

    public static function format(float|int|string|null $amount, ?string $lang = null): string
    {
        return Number::currency((float) $amount, 'AED', static::locale($lang));
    }
}
