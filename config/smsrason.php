<?php

return [
    // Адрес API шлюза SmsRason (Sendline).
    'url' => env('SMSRASON_URL', 'https://smsrason.com/api/v1'),

    // Ключ интеграции. Ключ сам задаёт имя отправителя, поэтому поля sender нет.
    'key' => env('SMSRASON_API_KEY'),

    // Секунды на соединение и на весь запрос.
    'connect_timeout' => (int) env('SMSRASON_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('SMSRASON_TIMEOUT', 15),
];
