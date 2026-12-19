<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

final readonly class RuleViolation
{
    public function __construct(
        public string $key,
        public ?string $field = null,
    ) {
    }
}
