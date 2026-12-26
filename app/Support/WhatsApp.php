<?php

namespace App\Support;

/** Turns a phone number as people type it into the digits a wa.me link needs. */
final class WhatsApp
{
    public static function digits(?string $number): ?string
    {
        $number = trim((string) $number);
        $digits = (string) preg_replace('/\D+/', '', $number);

        if (! str_starts_with($number, '+')) {
            // 00 90 ... is the international prefix; a single 0 is a Turkish local number.
            if (str_starts_with($digits, '00')) {
                $digits = substr($digits, 2);
            } elseif (str_starts_with($digits, '0')) {
                $digits = '90'.substr($digits, 1);
            }
        }

        return strlen($digits) >= 10 ? $digits : null;
    }
}
