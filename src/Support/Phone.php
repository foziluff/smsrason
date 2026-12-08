<?php

namespace Foziluff\SmsRason\Support;

/** Таджикский номер в виде, который берёт шлюз: `992` и 9 цифр. */
final class Phone
{
    /**
     * `+992 (90) 123-45-67`, `00992901234567`, `901234567` → `992901234567`; null, если это не таджикский номер.
     * Пробелы, `+`, скобки, точки и дефисы отбрасываются; к 9 цифрам добавляется код страны.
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
