<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\ValueObject;

final readonly class NewIssue
{
    public function __construct(
        public string $title,
        public string $description,
    ) {
    }
}
