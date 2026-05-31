<?php

declare(strict_types=1);

namespace BonusBall\Client\Tests\Unit;

use BonusBall\Client\BonusBallClient;
use BonusBall\Client\Dto\Input\CreateTransactionInput;
use BonusBall\Client\Dto\PaginatedResult;
use BonusBall\Client\Dto\TransactionDto;
use BonusBall\Client\Enums\TransactionType;
use BonusBall\Client\Exceptions\AuthenticationException;
use BonusBall\Client\Exceptions\NotFoundException;
use BonusBall\Client\Exceptions\UnprocessableException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class TransactionResourceTest extends TestCase
{
    private function makeClient(MockHandler $mock): BonusBallClient
    {
        $http = new Client(['handler' => HandlerStack::create($mock)]);

        return new BonusBallClient($http);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function transactionPayload(array $overrides = []): array
    {
        return array_merge([
            'uuid' => '019602a0-0000-7000-8000-000000000003',
            'type' => 'add',
            'amount' => 100,
            'balance_before' => 400,
            'balance_after' => 500,
            'notes' => null,
            'reason' => null,
            'client_uuid' => '019602a0-0000-7000-8000-000000000001',
            'project_uuid' => '019602a0-0000-7000-8000-000000000004',
            'created_at' => '2024-01-01T00:00:00+00:00',
        ], $overrides);
    }

    private function paginatedPayload(int $count = 1): array
    {
        return [
            'data' => array_fill(0, $count, $this->transactionPayload()),
            'links' => [
                'first' => 'http://localhost/api/v1/transactions?page=1',
                'last' => 'http://localhost/api/v1/transactions?page=1',
                'prev' => null,
                'next' => null,
            ],
            'meta' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 15,
                'total' => $count,
                'from' => 1,
                'to' => $count,
            ],
        ];
    }

    public function test_create_returns_transaction_dto(): void
    {
        $mock = new MockHandler([
            new Response(201, [], json_encode(['data' => $this->transactionPayload()])),
        ]);

        $tx = $this->makeClient($mock)->transactions()->create(
            '019602a0-0000-7000-8000-000000000001',
            new CreateTransactionInput(
                type: TransactionType::Add,
                amount: 100,
                reasonUuid: '019602a0-0000-7000-8000-000000000002',
            ),
        );

        $this->assertInstanceOf(TransactionDto::class, $tx);
        $this->assertSame(TransactionType::Add, $tx->type);
        $this->assertSame(100, $tx->amount);
        $this->assertSame(500, $tx->balanceAfter);
    }

    public function test_list_by_client_returns_paginated_result(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->paginatedPayload(3))),
        ]);

        $result = $this->makeClient($mock)->transactions()->listByClient('019602a0-0000-7000-8000-000000000001');

        $this->assertInstanceOf(PaginatedResult::class, $result);
        $this->assertCount(3, $result->items);
        $this->assertSame(1, $result->currentPage);
        $this->assertSame(3, $result->total);
        $this->assertContainsOnlyInstancesOf(TransactionDto::class, $result->items);
    }

    public function test_list_returns_paginated_result(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode($this->paginatedPayload(2))),
        ]);

        $result = $this->makeClient($mock)->transactions()->list();

        $this->assertInstanceOf(PaginatedResult::class, $result);
        $this->assertCount(2, $result->items);
    }

    public function test_create_throws_not_found_when_client_missing(): void
    {
        $this->expectException(NotFoundException::class);

        $mock = new MockHandler([
            new Response(404, [], json_encode(['message' => 'Not Found'])),
        ]);

        $this->makeClient($mock)->transactions()->create(
            'nonexistent-uuid',
            new CreateTransactionInput(type: TransactionType::Add, amount: 100, reasonUuid: 'some-uuid'),
        );
    }

    public function test_create_throws_unprocessable_on_insufficient_balance(): void
    {
        $this->expectException(UnprocessableException::class);

        $errors = ['amount' => ['Insufficient balance.']];
        $mock = new MockHandler([
            new Response(422, [], json_encode(['message' => 'The given data was invalid.', 'errors' => $errors])),
        ]);

        $this->makeClient($mock)->transactions()->create(
            '019602a0-0000-7000-8000-000000000001',
            new CreateTransactionInput(type: TransactionType::Reduce, amount: 99999, reasonUuid: 'some-uuid'),
        );
    }

    public function test_create_throws_authentication_exception_on_401(): void
    {
        $this->expectException(AuthenticationException::class);

        $mock = new MockHandler([
            new Response(401, [], json_encode(['message' => 'Unauthenticated.'])),
        ]);

        $this->makeClient($mock)->transactions()->create(
            '019602a0-0000-7000-8000-000000000001',
            new CreateTransactionInput(type: TransactionType::Add, amount: 50, reasonUuid: 'some-uuid'),
        );
    }

    public function test_list_throws_authentication_exception_on_401(): void
    {
        $this->expectException(AuthenticationException::class);

        $mock = new MockHandler([
            new Response(401, [], json_encode(['message' => 'Unauthenticated.'])),
        ]);

        $this->makeClient($mock)->transactions()->list();
    }
}
