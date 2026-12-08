<?php

namespace Foziluff\SmsRason\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * `client_reference` сообщения: повтор с тем же reference (ретрай, двойной клик, повторный запуск крона)
 * шлюз отвечает тем же сообщением и списывает один раз. Латиница, цифры, `.`, `_`, `-`;
 * до 64 символов, у рассылки до 60 (к ней добавляются суффиксы `.p1`, `.r1`).
 */
final class SmsReference
{
    public const int MAX_LENGTH = 64;

    public const int BULK_MAX_LENGTH = 60;

    /** Новый уникальный reference: каждый вызов — отдельное сообщение. */
    public static function generate(string $prefix = 'sms'): string
    {
        return $prefix.'-'.Str::lower((string) Str::ulid());
    }

    /** @throws InvalidArgumentException */
    public static function assertValid(string $reference, bool $bulk = false): void
    {
        $max = $bulk ? self::BULK_MAX_LENGTH : self::MAX_LENGTH;
        if (preg_match('/^[A-Za-z0-9._-]{1,'.$max.'}$/D', $reference) !== 1) {
            throw new InvalidArgumentException("SMS reference must be 1-$max characters of latin letters, digits, '.', '_' or '-'.");
        }
    }
}
