<?php

namespace Foziluff\SmsRason\Exceptions;

/** The gateway refused the phone or the text (422); a bulk names the refused numbers by their positions (from zero). */
class SmsRejectedException extends SmsException
{
    protected const string MESSAGE = 'The SMS gateway rejected the phone or the text.';

    /** @param  list<int>  $positions */
    public function __construct(public readonly array $positions = [])
    {
        parent::__construct();
    }
}
