<?php

namespace BonusBall\Client\Exceptions;

class NotFoundException extends BonusBallException
{
    public function __construct(string $resource, string $uuid, ?\Throwable $previous = null)
    {
        parent::__construct("Resource [{$resource}] with UUID [{$uuid}] was not found.", 404, $previous);
    }
}
