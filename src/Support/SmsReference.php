<?php

namespace Foziluff\SmsRason\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The gateway's `client_reference` of a message: a repeat with the same one (a retry, a double click, a second
 * cron run) is answered with the same message and charged once. Latin letters, digits, `.`, `_`, `-`;
 * up to 64 characters, a bulk's up to 60 (it gets the `.p1`, `.r1` suffixes).
 */
final class SmsReference
{
    public const int MAX_LENGTH = 64;

    public const int BULK_MAX_LENGTH = 60;

    /** A new unique reference: every call is a message of its own. */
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
