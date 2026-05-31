<?php

namespace BonusBall\Client;

use BonusBall\Client\Resources\ClientResource;
use BonusBall\Client\Resources\ReasonResource;
use BonusBall\Client\Resources\TransactionResource;
use GuzzleHttp\Client;

class BonusBallClient
{
    public function __construct(private readonly Client $http) {}

    public static function create(string $baseUrl, string $token, int $timeout = 10): self
    {
        $baseUrl = rtrim($baseUrl, '/').'/api/v1/';

        $http = new Client([
            'base_uri' => $baseUrl,
            'timeout' => $timeout,
            'headers' => [
                'Authorization' => "Bearer {$token}",
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ]);

        return new self($http);
    }

    public function clients(): ClientResource
    {
        return new ClientResource($this->http);
    }

    public function transactions(): TransactionResource
    {
        return new TransactionResource($this->http);
    }

    public function reasons(): ReasonResource
    {
        return new ReasonResource($this->http);
    }
}
