<?php

namespace Foziluff\SmsRason\Exceptions;

/** The gateway is down after every retry (5xx, timeout, dropped connection). */
class SmsGatewayUnavailableException extends SmsException
{
    protected const string MESSAGE = 'The SMS gateway is unavailable.';
}
