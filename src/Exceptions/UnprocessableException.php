<?php

namespace BonusBall\Client\Exceptions;

class UnprocessableException extends BonusBallException
{
    /**
     * @param array<string, string[]> $errors
     */
    public function __construct(
        private readonly array $errors,
        ?\Throwable $previous = null,
    ) {
        parent::__construct('The given data was invalid.', 422, $previous);
    }

    /**
     * @return array<string, string[]>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
