<?php

namespace BonusBall\Client\Dto;

readonly class ClientDto
{
    public function __construct(
        public string $uuid,
        public string $name,
        public ?string $externalId,
        public ?string $email,
        public ?string $phone,
        public int $balance,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            uuid: $data['uuid'],
            name: $data['name'],
            externalId: $data['external_id'] ?? null,
            email: $data['email'] ?? null,
            phone: $data['phone'] ?? null,
            balance: $data['balance'],
        );
    }
}
