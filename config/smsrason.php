<?php

return [
    // The SmsRason (Sendline) gateway API address.
    'url' => env('SMSRASON_URL', 'https://smsrason.com/api/v1'),

    // The integration key. The key defines the sender name, so there is no sender field.
    'key' => env('SMSRASON_API_KEY'),

    // Seconds to connect and for the whole request.
    'connect_timeout' => (int) env('SMSRASON_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('SMSRASON_TIMEOUT', 15),
];
