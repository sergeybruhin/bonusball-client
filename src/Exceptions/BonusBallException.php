<?php

namespace BonusBall\Client\Exceptions;

use RuntimeException;

class BonusBallException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
