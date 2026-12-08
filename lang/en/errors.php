<?php

return [
    'account_blocked' => 'The SMS gateway denied access: the account is blocked or the key is not an integration key.',
    'already_sent' => 'This SMS was already sent with another text; the repeat was not sent.',
    'balance_insufficient' => 'The SMS gateway balance is too low.',
    'gateway_unavailable' => 'The SMS gateway is unavailable. Try again later.',
    'key_rejected' => 'The SMS gateway rejected the key: check SMSRASON_API_KEY.',
    'not_configured' => 'SMS is not configured: set SMSRASON_API_KEY.',
    'rate_limited' => 'The per-minute SMS limit is reached. Try again in a minute.',
    'rejected' => 'The SMS gateway rejected the message: check the number and the text.',
    'text_invalid' => 'SMS text: 1 to 1530 characters, at most 10 parts and no control characters.',
    'phone_invalid' => 'Invalid number: a Tajik number is expected, e.g. +992 90 123 45 67.',
];
