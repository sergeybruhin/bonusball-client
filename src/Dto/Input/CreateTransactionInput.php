<?php

namespace BonusBall\Client\Dto\Input;

use BonusBall\Client\Enums\TransactionType;

readonly class CreateTransactionInput
{
    public function __construct(
        public TransactionType $type,
        public int $amount,
        public string $reasonUuid,
        public ?string $notes = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'type' => $this->type->value,
            'amount' => $this->amount,
            'reason_id' => $this->reasonUuid,
            'notes' => $this->notes,
        ], fn ($value) => $value !== null);
    }
}
