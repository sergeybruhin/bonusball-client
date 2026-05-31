<?php

namespace BonusBall\Client\Dto;

/**
 * @template T
 */
readonly class PaginatedResult
{
    /**
     * @param T[] $items
     */
    public function __construct(
        public array $items,
        public int $currentPage,
        public int $lastPage,
        public int $perPage,
        public int $total,
    ) {}
}
