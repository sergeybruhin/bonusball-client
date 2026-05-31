<?php

namespace BonusBall\Client\Dto\Input;

readonly class CreateClientInput
{
    public function __construct(
        public string $name,
        public ?string $externalId = null,
        public ?string $email = null,
        public ?string $phone = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'external_id' => $this->externalId,
            'email' => $this->email,
            'phone' => $this->phone,
        ], fn ($value) => $value !== null);
    }
}
