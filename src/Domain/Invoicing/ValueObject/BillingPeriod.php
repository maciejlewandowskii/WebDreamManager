<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use DateTimeImmutable;

final readonly class BillingPeriod
{
    public function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
    ) {}
}
