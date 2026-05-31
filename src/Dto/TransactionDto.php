<?php

namespace BonusBall\Client\Dto;

use BonusBall\Client\Enums\TransactionType;

readonly class TransactionDto
{
    public function __construct(
        public string $uuid,
        public TransactionType $type,
        public int $amount,
        public int $balanceBefore,
        public int $balanceAfter,
        public ?string $notes,
        public ?ReasonDto $reason,
        public ?string $clientUuid,
        public ?string $projectUuid,
        public \DateTimeImmutable $createdAt,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            uuid: $data['uuid'],
            type: TransactionType::from($data['type']),
            amount: $data['amount'],
            balanceBefore: $data['balance_before'],
            balanceAfter: $data['balance_after'],
            notes: $data['notes'] ?? null,
            reason: isset($data['reason']) ? ReasonDto::fromArray($data['reason']) : null,
            clientUuid: $data['client_uuid'] ?? null,
            projectUuid: $data['project_uuid'] ?? null,
            createdAt: new \DateTimeImmutable($data['created_at']),
        );
    }
}
