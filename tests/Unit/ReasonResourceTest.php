<?php

declare(strict_types=1);

namespace BonusBall\Client\Tests\Unit;

use BonusBall\Client\BonusBallClient;
use BonusBall\Client\Dto\ReasonDto;
use BonusBall\Client\Enums\ApplicableType;
use BonusBall\Client\Exceptions\AuthenticationException;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ReasonResourceTest extends TestCase
{
    private function makeClient(MockHandler $mock): BonusBallClient
    {
        $http = new Client(['handler' => HandlerStack::create($mock)]);

        return new BonusBallClient($http);
    }

    /**
     * @return array<string, mixed>
     */
    private function reasonPayload(): array
    {
        return [
            'uuid' => '019602a0-0000-7000-8000-000000000002',
            'name' => 'Purchase Bonus',
            'slug' => 'purchase-bonus',
            'applicable_type' => 'add',
            'is_active' => true,
        ];
    }

    public function test_list_returns_array_of_reason_dtos(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['data' => [$this->reasonPayload(), $this->reasonPayload()]])),
        ]);

        $reasons = $this->makeClient($mock)->reasons()->list();

        $this->assertCount(2, $reasons);
        $this->assertContainsOnlyInstancesOf(ReasonDto::class, $reasons);
        $this->assertSame('Purchase Bonus', $reasons[0]->name);
        $this->assertSame(ApplicableType::Add, $reasons[0]->applicableType);
        $this->assertTrue($reasons[0]->isActive);
    }

    public function test_list_returns_empty_array_when_no_reasons(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['data' => []])),
        ]);

        $this->assertSame([], $this->makeClient($mock)->reasons()->list());
    }

    public function test_list_throws_authentication_exception_on_401(): void
    {
        $this->expectException(AuthenticationException::class);

        $mock = new MockHandler([
            new Response(401, [], json_encode(['message' => 'Unauthenticated.'])),
        ]);

        $this->makeClient($mock)->reasons()->list();
    }
}
