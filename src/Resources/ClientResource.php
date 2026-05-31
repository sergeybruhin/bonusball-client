<?php

namespace BonusBall\Client\Resources;

use BonusBall\Client\Dto\ClientDto;
use BonusBall\Client\Dto\Input\CreateClientInput;
use BonusBall\Client\Exceptions\AuthenticationException;
use BonusBall\Client\Exceptions\BonusBallException;
use BonusBall\Client\Exceptions\NotFoundException;
use BonusBall\Client\Exceptions\UnprocessableException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

class ClientResource
{
    public function __construct(private readonly Client $http) {}

    public function create(CreateClientInput $input): ClientDto
    {
        try {
            $response = $this->http->post('clients', ['json' => $input->toArray()]);

            return ClientDto::fromArray(json_decode($response->getBody()->getContents(), true)['data']);
        } catch (ClientException $e) {
            throw $this->mapException($e, 'client', '');
        }
    }

    public function find(string $uuid): ClientDto
    {
        try {
            $response = $this->http->get("clients/{$uuid}");

            return ClientDto::fromArray(json_decode($response->getBody()->getContents(), true)['data']);
        } catch (ClientException $e) {
            throw $this->mapException($e, 'client', $uuid);
        }
    }

    private function mapException(ClientException $e, string $resource, string $uuid): BonusBallException
    {
        $status = $e->getResponse()->getStatusCode();

        return match ($status) {
            401 => new AuthenticationException($e),
            404 => new NotFoundException($resource, $uuid, $e),
            422 => new UnprocessableException(
                json_decode($e->getResponse()->getBody()->getContents(), true)['errors'] ?? [],
                $e,
            ),
            default => new BonusBallException($e->getMessage(), $status, $e),
        };
    }
}
