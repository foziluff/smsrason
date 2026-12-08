<?php

namespace Foziluff\SmsRason\Rules;

use Closure;
use Foziluff\SmsRason\Support\Phone;
use Illuminate\Contracts\Validation\ValidationRule;

/** Таджикский номер в любом виде (`+992 90 123 45 67`, `901234567`): `'phone' => ['required', new SmsPhone]`. */
class SmsPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Phone::valid($value)) {
            $fail('The :attribute must be a valid Tajik phone number.')->translate();
        }
    }
}
