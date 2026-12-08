<?php

namespace Foziluff\SmsRason\Facades;

use Foziluff\SmsRason\Services\SmsRasonService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Foziluff\SmsRason\Support\SmsSent send(string $phone, string $text, ?string $reference = null, bool $wait = false)
 * @method static \Foziluff\SmsRason\Support\SmsSent bulk(iterable<string|null> $phones, string $text, ?string $reference = null, bool $wait = false)
 * @method static bool configured()
 * @method static string|null host()
 *
 * @see SmsRasonService
 */
class SmsRason extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SmsRasonService::class;
    }
}
