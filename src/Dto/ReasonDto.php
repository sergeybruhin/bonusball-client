<?php

namespace BonusBall\Client\Dto;

use BonusBall\Client\Enums\ApplicableType;

readonly class ReasonDto
{
    public function __construct(
        public string $uuid,
        public string $name,
        public string $slug,
        public ApplicableType $applicableType,
        public bool $isActive,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            uuid: $data['uuid'],
            name: $data['name'],
            slug: $data['slug'],
            applicableType: ApplicableType::from($data['applicable_type']),
            isActive: $data['is_active'],
        );
    }
}
