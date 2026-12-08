<?php

namespace Foziluff\SmsRason\Exceptions;

/** Шлюз отклонил номер или текст (422); при рассылке — позиции отклонённых номеров (с нуля). */
class SmsRejectedException extends SmsException
{
    protected const string MESSAGE = 'The SMS gateway rejected the phone or the text.';

    /** @param  list<int>  $positions */
    public function __construct(public readonly array $positions = [])
    {
        parent::__construct();
    }
}
