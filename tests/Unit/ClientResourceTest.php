<?php

declare(strict_types=1);

namespace BonusBall\Client\Tests\Unit;

use BonusBall\Client\BonusBallClient;
use BonusBall\Client\Dto\ClientDto;
use BonusBall\Client\Dto\Input\CreateClientInput;
use BonusBall\Client\Exceptions\AuthenticationException;
use BonusBall\Client\Exceptions\NotFoundException;
use BonusBall\Client\Exceptions\UnprocessableException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ClientResourceTest extends TestCase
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
    private function clientPayload(array $overrides = []): array
    {
        return array_merge([
            'uuid' => '019602a0-0000-7000-8000-000000000001',
            'name' => 'Ivan Petrov',
            'external_id' => null,
            'email' => 'ivan@example.com',
            'phone' => '+79001234567',
            'balance' => 500,
        ], $overrides);
    }

    public function test_create_returns_client_dto(): void
    {
        $mock = new MockHandler([
            new Response(201, [], json_encode(['data' => $this->clientPayload()])),
        ]);

        $client = $this->makeClient($mock)->clients()->create(
            new CreateClientInput(name: 'Ivan Petrov', email: 'ivan@example.com', phone: '+79001234567'),
        );

        $this->assertInstanceOf(ClientDto::class, $client);
        $this->assertSame('Ivan Petrov', $client->name);
        $this->assertSame('ivan@example.com', $client->email);
        $this->assertSame(500, $client->balance);
    }

    public function test_find_returns_client_dto(): void
    {
        $uuid = '019602a0-0000-7000-8000-000000000001';
        $mock = new MockHandler([
            new Response(200, [], json_encode(['data' => $this->clientPayload(['uuid' => $uuid])])),
        ]);

        $client = $this->makeClient($mock)->clients()->find($uuid);

        $this->assertSame($uuid, $client->uuid);
    }

    public function test_find_throws_not_found_on_404(): void
    {
        $this->expectException(NotFoundException::class);

        $mock = new MockHandler([
            new Response(404, [], json_encode(['message' => 'Not Found'])),
        ]);

        $this->makeClient($mock)->clients()->find('nonexistent-uuid');
    }

    public function test_create_throws_authentication_exception_on_401(): void
    {
        $this->expectException(AuthenticationException::class);

        $mock = new MockHandler([
            new Response(401, [], json_encode(['message' => 'Unauthenticated.'])),
        ]);

        $this->makeClient($mock)->clients()->create(new CreateClientInput(name: 'Ivan'));
    }

    public function test_create_throws_unprocessable_exception_on_422(): void
    {
        $this->expectException(UnprocessableException::class);

        $errors = ['name' => ['The name field is required.']];
        $mock = new MockHandler([
            new Response(422, [], json_encode(['message' => 'The given data was invalid.', 'errors' => $errors])),
        ]);

        $this->makeClient($mock)->clients()->create(new CreateClientInput(name: ''));
    }

    public function test_unprocessable_exception_exposes_errors(): void
    {
        $errors = ['email' => ['The email field must be a valid email address.']];
        $mock = new MockHandler([
            new Response(422, [], json_encode(['message' => 'The given data was invalid.', 'errors' => $errors])),
        ]);

        try {
            $this->makeClient($mock)->clients()->create(new CreateClientInput(name: 'Ivan', email: 'not-an-email'));
            $this->fail('Expected UnprocessableException');
        } catch (UnprocessableException $e) {
            $this->assertSame($errors, $e->errors());
        }
    }
}
