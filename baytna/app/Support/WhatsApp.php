<?php

namespace App\Support;

/** Click-to-chat links (wa.me). Nothing is sent by the server; WhatsApp opens on the landlord's device with the text filled in. */
class WhatsApp
{
    /**
     * International digits for wa.me, or null when the number cannot be used.
     * UAE local formats are accepted: 050 123 4567, 50 123 4567, 00971..., +971 ...
     */
    public static function number(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (preg_match('/^0(5\d{8})$/', $digits, $m)) { // 05x xxx xxxx
            $digits = '971'.$m[1];
        } elseif (preg_match('/^5\d{8}$/', $digits)) {   // 5x xxx xxxx
            $digits = '971'.$digits;
        }

        // E.164 allows 8 to 15 digits; a leading 0 means it is still a local number we cannot place.
        return preg_match('/^[1-9]\d{7,14}$/', $digits) ? $digits : null;
    }

    public static function link(?string $phone, string $text): ?string
    {
        $number = static::number($phone);

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($text) : null;
    }
}
