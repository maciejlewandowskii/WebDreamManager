<?php

declare(strict_types=1);

namespace App\Infrastructure\Listing;

use DateTimeImmutable;

final readonly class ListCriteria
{
    public function __construct(
        public ?string $search = null,
        public ?string $status = null,
        public ?string $customerId = null,
        public ?string $projectId = null,
        public ?string $dateField = null,
        public ?DateTimeImmutable $dateFrom = null,
        public ?DateTimeImmutable $dateTo = null,
        public ?string $amountMin = null,
        public ?string $amountMax = null,
        public string $sortBy = '',
        public string $sortDirection = 'DESC',
        public int $offset = 0,
        public int $limit = 0,
    ) {
    }

    public static function isUuid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i', $value) === 1;
    }
}
