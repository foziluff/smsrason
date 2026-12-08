<?php

namespace Foziluff\SmsRason\Support;

/** A Tajik phone number as the gateway takes it: `992` and 9 digits. */
final class Phone
{
    /**
     * `+992 (90) 123-45-67`, `00992901234567`, `901234567` → `992901234567`; null when it is not a Tajik number.
     * Spaces, `+`, brackets, dots and dashes are dropped; 9 local digits get the country code.
     */
    public static function normalize(?string $phone): ?string
    {
        $phone = trim((string) $phone);
        if (preg_match('/^\+?[\d\s().\-]+$/D', $phone) !== 1) {
            return null;
        }
        $digits = (string) preg_replace('/\D/', '', $phone);
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 12 && str_starts_with($digits, '992')) {
            return $digits;
        }

        return strlen($digits) === 9 ? '992'.$digits : null;
    }

    public static function valid(?string $phone): bool
    {
        return self::normalize($phone) !== null;
    }
}
