<?php

namespace BonusBall\Client\Exceptions;

class AuthenticationException extends BonusBallException
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct('Invalid or missing authentication token.', 401, $previous);
    }
}
