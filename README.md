# SmsRason SMS for Laravel

Простая отправка SMS через шлюз [SmsRason](https://smsrason.com) (Sendline) — одной строкой.

```php
SmsRason::send('+992 90 123 45 67', 'Салом! Код: 4821');
```

## Features

- **Одна строка**: `SmsRason::send($phone, $text)` — без билдеров, DTO и настроек.
- **Никаких двойных списаний**: у каждого сообщения есть `client_reference`. Таймаут, 5xx и обрыв связи повторяются с тем же reference — шлюз отвечает тем же сообщением и списывает один раз.
- **Рассылки любого размера**: `SmsRason::bulk($phones, $text)` сам режет на запросы по 500, убирает дубли и неверные номера, а номера, отклонённые шлюзом, выкидывает и досылает остальным.
- **Номер в любом виде**: `+992 (90) 123-45-67`, `00992901234567`, `901234567` → `992901234567`.
- **Лишний запрос не уходит**: текст, который шлюз отклонит (больше 10 частей, управляющие символы), отсекается до запроса. Подсчёт частей GSM-7 / UCS-2 такой же, как у шлюза.
- **Понятные ошибки**: каждая причина — свой класс исключения. Без переводов и привязки к языку: тексты для пользователя задаёт сам проект.
- **Безопасно**: ключ только в заголовке, в лог не попадают ни номер, ни текст, ни ключ.
- **Zero config**: публиковать ничего не нужно, хватает одной переменной в `.env`. Работает с `config:cache` и Octane.

## Requirements

- PHP 8.3+
- Laravel 11.x (or higher)

## Installation

```bash
composer require foziluff/smsrason
```

## Configuration

Добавьте ключ интеграции в `.env`:

```env
SMSRASON_API_KEY=sms_xxxxxxxxxxxxxxxx
```

Ключ сам задаёт имя отправителя — передавать `sender` не нужно.

Необязательные переменные:

```env
SMSRASON_URL=https://smsrason.com/api/v1
SMSRASON_CONNECT_TIMEOUT=5
SMSRASON_TIMEOUT=15
```

Если нужно поменять конфиг (необязательно):

```bash
php artisan vendor:publish --tag=smsrason-config
```

## Usage

### Одно SMS

```php
use Foziluff\SmsRason\Facades\SmsRason;

$sent = SmsRason::send('+992 90 123 45 67', 'Ваш заказ #1234 готов');

$sent->id();        // 1000 — id сообщения в шлюзе
$sent->cost;        // 16 — стоимость в дирамах
$sent->costText();  // "0.16" — в сомони
```

### Защита от повторной отправки (reference)

Передайте свой `reference`, и повтор (двойной клик, повторный запуск крона, ретрай очереди) не отправит и не спишет второй раз:

```php
SmsRason::send($client->phone, $text, reference: "order-{$order->id}");
SmsRason::send($client->phone, $text, reference: "order-{$order->id}"); // то же сообщение, cost = 0
```

Reference: латиница, цифры, `.`, `_`, `-`, до 64 символов (у рассылки до 60). Без него каждый вызов — новое сообщение.

### Рассылка

```php
$sent = SmsRason::bulk(
    ['+992 90 123 45 67', '918887766', 'не номер', '992901234567'],
    'Скидка 20% до воскресенья!',
);

$sent->count();   // 2 — принято
$sent->rejected;  // 2 — неверный номер и дубль
$sent->ids;       // [1001, 1002]
$sent->cost;      // общая стоимость в дирамах
```

### В очереди и кроне

Шлюз пропускает 600 сообщений в минуту. На странице лучше сразу показать ошибку, а в фоне — подождать лимит:

```php
SmsRason::send($phone, $text, reference: "remind-{$sale->id}", wait: true);
SmsRason::bulk($phones, $text, wait: true);
```

### Без фасада

```php
use Foziluff\SmsRason\Services\SmsRasonService;

public function __construct(private SmsRasonService $sms) {}

$this->sms->send($phone, $text);
```

### Проверить, настроен ли шлюз

```php
if (SmsRason::configured()) {
    // ...
}

SmsRason::host(); // "smsrason.com" — показать в админке (ключ никогда не показывается)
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

Хелперы:

```php
use Foziluff\SmsRason\Support\Phone;
use Foziluff\SmsRason\Support\SmsText;

Phone::normalize('+992 (90) 123-45-67'); // "992901234567"
Phone::normalize('12345');               // null
SmsText::segments('Салом!');             // 1 — на сколько частей разобьётся
SmsText::fits($text);                    // возьмёт ли шлюз текст
```

## Error Handling

Все ошибки наследуют `Foziluff\SmsRason\Exceptions\SmsException`. Причину говорит **класс** исключения, а текст для пользователя вы пишете сами, на языке своего проекта. `getMessage()` — короткий английский текст для логов.

| Исключение | Когда |
|---|---|
| `SmsNotConfiguredException` | не задан `SMSRASON_API_KEY` |
| `SmsRejectedException` | неверный номер или текст (422) |
| `SmsBalanceInsufficientException` | не хватает денег на балансе (402) |
| `SmsKeyRejectedException` | шлюз не принял ключ (401) |
| `SmsAccountBlockedException` | аккаунт заблокирован (403) |
| `SmsAlreadySentException` | reference уже использован с другим текстом (409) |
| `SmsRateLimitedException` | исчерпан лимит в минуту (429) |
| `SmsGatewayUnavailableException` | шлюз недоступен после 4 попыток |

Простой вариант — поймать всё одним `catch`:

```php
use Foziluff\SmsRason\Exceptions\SmsException;

try {
    SmsRason::send($phone, $text);
} catch (SmsException $e) {
    report($e);
    return back()->withErrors(['sms' => 'Не удалось отправить SMS']);
}
```

Свой текст на каждую причину — один раз в `bootstrap/app.php`:

```php
use Foziluff\SmsRason\Exceptions;

->withExceptions(function (Exceptions $exceptions) {
    $exceptions->render(fn (Exceptions\SmsBalanceInsufficientException $e) => response()->json(['message' => 'Пополните баланс SMS'], 402));
    $exceptions->render(fn (Exceptions\SmsRejectedException $e) => response()->json(['message' => 'Проверьте номер и текст'], 422));
    $exceptions->render(fn (Exceptions\SmsException $e) => response()->json(['message' => 'SMS не отправлено, попробуйте позже'], 424));
})
```

Сообщения правил `SmsPhone` и `SmsMessage` по умолчанию английские, как у стандартных правил Laravel. Перевести их можно в `lang/ru.json` проекта, ключ — английский текст:

```json
{
    "The :attribute must be a valid Tajik phone number.": "Поле :attribute должно быть таджикским номером.",
    "The :attribute must be 1-1530 characters, at most 10 SMS parts, without control characters.": "Текст SMS: до 1530 символов и не больше 10 частей."
}
```

## Testing

Пакет ходит через HTTP-клиент Laravel, поэтому в тестах достаточно `Http::fake()`:

```php
Http::fake([
    'smsrason.com/*' => Http::response(['id' => 1000, 'cost' => 16], 201),
]);

SmsRason::send('901234567', 'Тест');

Http::assertSent(fn ($request) => $request['phone'] === '992901234567');
```

## License

The MIT License (MIT).
