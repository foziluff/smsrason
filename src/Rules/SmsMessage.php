<?php

namespace Foziluff\SmsRason\Rules;

use Closure;
use Foziluff\SmsRason\Support\SmsText;
use Illuminate\Contracts\Validation\ValidationRule;

/** Текст, который возьмёт шлюз: `'text' => ['required', new SmsMessage]`. */
class SmsMessage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! SmsText::fits($value)) {
            $fail('smsrason::errors.text_invalid')->translate();
        }
    }
}
