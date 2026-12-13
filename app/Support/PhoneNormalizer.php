<?php

namespace App\Support;

/**
 * Turns what people type into one E.164-like string (+9665XXXXXXXX), or null when it is not a valid mobile.
 * Same rules as the browser (spec 4.3), plus Arabic-Indic digits.
 */
final class PhoneNormalizer
{
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $raw = strtr($raw, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        $ph = preg_replace('/[^\d+]/', '', $raw);
        $digits = preg_replace('/\D/', '', $ph);

        if (str_starts_with($ph, '+')) {
            $p = '+'.$digits;
        } elseif (preg_match('/^05\d{8}$/', $digits)) {
            $p = '+966'.substr($digits, 1);
        } elseif (preg_match('/^5\d{8}$/', $digits)) {
            $p = '+966'.$digits;
        } elseif (str_starts_with($ph, '00')) {
            $p = '+'.substr($digits, 2);
        } else {
            return null;
        }

        if (! preg_match('/^\+\d{8,15}$/', $p)) {
            return null;
        }
        if (str_starts_with($p, '+966') && ! preg_match('/^\+9665\d{8}$/', $p)) {
            return null;
        }

        return $p;
    }
}
