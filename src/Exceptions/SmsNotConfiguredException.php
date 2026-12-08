<?php

namespace Foziluff\SmsRason\Exceptions;

/** Не задан SMSRASON_API_KEY или SMSRASON_URL. */
class SmsNotConfiguredException extends SmsException
{
    protected const string KEY = 'not_configured';
}
