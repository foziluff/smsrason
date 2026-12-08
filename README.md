# SmsRason SMS for Laravel

Send SMS through the [SmsRason](https://smsrason.com) (Sendline) gateway in one line.

```php
SmsRason::send('+992 90 123 45 67', 'Your code: 4821');
```

## Features

- **One line**: `SmsRason::send($phone, $text)`: no builders, DTOs or setup.
- **Never charged twice**: every message carries a `client_reference`. Timeouts, 5xx errors and dropped connections are retried with the same reference, and the gateway answers a repeat with the same message and charges it once.
- **Bulk of any size**: `SmsRason::bulk($phones, $text)` splits into requests of 500, drops duplicates and invalid numbers, and resends to the rest when the gateway refuses some numbers.
- **Any phone format**: `+992 (90) 123-45-67`, `00992901234567` and `901234567` all become `992901234567`.
- **No wasted requests**: a text the gateway would refuse (over 10 parts, control characters) is rejected before any request. Parts are counted as GSM-7 / UCS-2, exactly as the gateway counts them.
- **Clear errors**: every failure reason has its own exception class. No translations and no language lock-in: your project writes its own user-facing texts.
- **Secure**: the key goes in the header only, and the log never holds the phone, the text or the key.
- **Zero config**: nothing to publish, one `.env` variable is enough. Works with `config:cache` and Octane.

## Requirements

- PHP 8.3+
- Laravel 11.x (or higher)

## Installation

```bash
composer require foziluff/smsrason
```

## Configuration

Add your integration key to `.env`:

```env
SMSRASON_API_KEY=sms_xxxxxxxxxxxxxxxx
```

The key defines the sender name, so there is no `sender` to pass.

Optional variables:

```env
SMSRASON_URL=https://smsrason.com/api/v1
SMSRASON_CONNECT_TIMEOUT=5
SMSRASON_TIMEOUT=15
```

To change the config file (optional):

```bash
php artisan vendor:publish --tag=smsrason-config
```

## Usage

### Send one SMS

```php
use Foziluff\SmsRason\Facades\SmsRason;

$sent = SmsRason::send('+992 90 123 45 67', 'Your order #1234 is ready');

$sent->id();        // 1000: the message id at the gateway
$sent->cost;        // 16: the cost in dirams
$sent->costText();  // "0.16": the cost in somoni
```

### Protection against double sending (reference)

Pass your own `reference`, and a repeat (a double click, a second cron run, a queue retry) is neither sent nor charged again:

```php
SmsRason::send($client->phone, $text, reference: "order-{$order->id}");
SmsRason::send($client->phone, $text, reference: "order-{$order->id}"); // the same message, cost = 0
```

A reference is latin letters, digits, `.`, `_` and `-`, up to 64 characters (up to 60 for a bulk). Without one, every call is a new message.

### Bulk

```php
$sent = SmsRason::bulk(
    ['+992 90 123 45 67', '918887766', 'not a phone', '992901234567'],
    '20% off until Sunday!',
);

$sent->count();   // 2: accepted
$sent->rejected;  // 2: an invalid number and a duplicate
$sent->ids;       // [1001, 1002]
$sent->cost;      // the total cost in dirams
```

### In queues and cron jobs

The gateway takes 600 messages a minute. On a page it is better to show the error at once; in the background, wait for the limit:

```php
SmsRason::send($phone, $text, reference: "remind-{$sale->id}", wait: true);
SmsRason::bulk($phones, $text, wait: true);
```

### Without the facade

```php
use Foziluff\SmsRason\Services\SmsRasonService;

public function __construct(private SmsRasonService $sms) {}

$this->sms->send($phone, $text);
```

### Check whether the gateway is configured

```php
if (SmsRason::configured()) {
    // ...
}

SmsRason::host(); // "smsrason.com": safe to show in an admin panel (the key is never exposed)
```

## Validation

```php
use Foziluff\SmsRason\Rules\SmsMessage;
use Foziluff\SmsRason\Rules\SmsPhone;

public function rules(): array
{
    return [
        'phone' => ['required', 'string', new SmsPhone],
        'text' => ['required', 'string', new SmsMessage],
    ];
}
```

Helpers:

```php
use Foziluff\SmsRason\Support\Phone;
use Foziluff\SmsRason\Support\SmsText;

Phone::normalize('+992 (90) 123-45-67'); // "992901234567"
Phone::normalize('12345');               // null
SmsText::segments('Hello!');             // 1: how many parts the text takes
SmsText::fits($text);                    // whether the gateway takes the text
```

## Error Handling

Every error extends `Foziluff\SmsRason\Exceptions\SmsException`. The exception **class** tells the reason; the user-facing text is yours, in your project's language. `getMessage()` is a short English text for logs.

| Exception | When |
|---|---|
| `SmsNotConfiguredException` | `SMSRASON_API_KEY` is not set |
| `SmsRejectedException` | invalid phone or text (422) |
| `SmsBalanceInsufficientException` | the balance is too low (402) |
| `SmsKeyRejectedException` | the gateway rejected the key (401) |
| `SmsAccountBlockedException` | the account is blocked (403) |
| `SmsAlreadySentException` | the reference was already used with another phone or text (409) |
| `SmsRateLimitedException` | the per-minute limit is reached (429) |
| `SmsGatewayUnavailableException` | the gateway is down after 4 attempts |

The simple way: catch everything at once.

```php
use Foziluff\SmsRason\Exceptions\SmsException;

try {
    SmsRason::send($phone, $text);
} catch (SmsException $e) {
    report($e);
    return back()->withErrors(['sms' => 'Could not send the SMS']);
}
```

Your own text for each reason, once, in `bootstrap/app.php`:

```php
use Foziluff\SmsRason\Exceptions;

->withExceptions(function (Exceptions $exceptions) {
    $exceptions->render(fn (Exceptions\SmsBalanceInsufficientException $e) => response()->json(['message' => 'Top up the SMS balance'], 402));
    $exceptions->render(fn (Exceptions\SmsRejectedException $e) => response()->json(['message' => 'Check the phone and the text'], 422));
    $exceptions->render(fn (Exceptions\SmsException $e) => response()->json(['message' => 'SMS not sent, try again later'], 424));
})
```

The `SmsPhone` and `SmsMessage` rules have English messages by default, like Laravel's own rules. To translate them, add the English text as a key to your project's `lang/<locale>.json`:

```json
{
    "The :attribute must be a valid Tajik phone number.": "Поле :attribute должно быть таджикским номером.",
    "The :attribute must be 1-1530 characters, at most 10 SMS parts, without control characters.": "Текст SMS: до 1530 символов и не больше 10 частей."
}
```

## Testing

The package uses Laravel's HTTP client, so `Http::fake()` is all you need in tests:

```php
Http::fake([
    'smsrason.com/*' => Http::response(['id' => 1000, 'cost' => 16], 201),
]);

SmsRason::send('901234567', 'Test');

Http::assertSent(fn ($request) => $request['phone'] === '992901234567');
```

## License

The MIT License (MIT).
