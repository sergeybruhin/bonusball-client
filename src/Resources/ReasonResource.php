<?php

namespace BonusBall\Client\Resources;

use BonusBall\Client\Dto\ReasonDto;
use BonusBall\Client\Exceptions\AuthenticationException;
use BonusBall\Client\Exceptions\BonusBallException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

class ReasonResource
{
    public function __construct(private readonly Client $http) {}

    /**
     * @return ReasonDto[]
     */
    public function list(): array
    {
        try {
            $response = $this->http->get('reasons');
            $data = json_decode($response->getBody()->getContents(), true)['data'];

            return array_map(fn (array $item) => ReasonDto::fromArray($item), $data);
        } catch (ClientException $e) {
            $status = $e->getResponse()->getStatusCode();

            throw match ($status) {
                401 => new AuthenticationException($e),
                default => new BonusBallException($e->getMessage(), $status, $e),
            };
        }
    }
}
