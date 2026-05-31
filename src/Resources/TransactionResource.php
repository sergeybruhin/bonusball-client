<?php

namespace BonusBall\Client\Resources;

use BonusBall\Client\Dto\Input\CreateTransactionInput;
use BonusBall\Client\Dto\PaginatedResult;
use BonusBall\Client\Dto\TransactionDto;
use BonusBall\Client\Exceptions\AuthenticationException;
use BonusBall\Client\Exceptions\BonusBallException;
use BonusBall\Client\Exceptions\NotFoundException;
use BonusBall\Client\Exceptions\UnprocessableException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

class TransactionResource
{
    public function __construct(private readonly Client $http) {}

    public function create(string $clientUuid, CreateTransactionInput $input): TransactionDto
    {
        try {
            $response = $this->http->post("clients/{$clientUuid}/transactions", ['json' => $input->toArray()]);

            return TransactionDto::fromArray(json_decode($response->getBody()->getContents(), true)['data']);
        } catch (ClientException $e) {
            throw $this->mapException($e, 'client', $clientUuid);
        }
    }

    /**
     * @return PaginatedResult<TransactionDto>
     */
    public function listByClient(string $clientUuid, int $page = 1): PaginatedResult
    {
        try {
            $response = $this->http->get("clients/{$clientUuid}/transactions", ['query' => ['page' => $page]]);

            return $this->buildPaginatedResult(json_decode($response->getBody()->getContents(), true));
        } catch (ClientException $e) {
            throw $this->mapException($e, 'client', $clientUuid);
        }
    }

    /**
     * @return PaginatedResult<TransactionDto>
     */
    public function list(int $page = 1): PaginatedResult
    {
        try {
            $response = $this->http->get('transactions', ['query' => ['page' => $page]]);

            return $this->buildPaginatedResult(json_decode($response->getBody()->getContents(), true));
        } catch (ClientException $e) {
            $status = $e->getResponse()->getStatusCode();

            throw match ($status) {
                401 => new AuthenticationException($e),
                default => new BonusBallException($e->getMessage(), $status, $e),
            };
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return PaginatedResult<TransactionDto>
     */
    private function buildPaginatedResult(array $payload): PaginatedResult
    {
        $items = array_map(fn (array $item) => TransactionDto::fromArray($item), $payload['data']);

        return new PaginatedResult(
            items: $items,
            currentPage: $payload['meta']['current_page'],
            lastPage: $payload['meta']['last_page'],
            perPage: $payload['meta']['per_page'],
            total: $payload['meta']['total'],
        );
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
