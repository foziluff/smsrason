<?php

namespace Foziluff\SmsRason\Rules;

use Closure;
use Foziluff\SmsRason\Support\SmsText;
use Illuminate\Contracts\Validation\ValidationRule;

/** A text the gateway takes: `'text' => ['required', new SmsMessage]`. */
class SmsMessage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! SmsText::fits($value)) {
            $fail('The :attribute must be 1-1530 characters, at most 10 SMS parts, without control characters.')->translate();
        }
    }
}
