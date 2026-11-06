<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\ValueObject;

use App\Domain\IssueTracker\Entity\IssueStatus;

final readonly class RemoteIssue
{
    /** @param string[] $labels */
    public function __construct(
        public string $externalId,
        public ?int $number,
        public string $title,
        public IssueStatus $status,
        public ?string $url = null,
        public ?string $assignee = null,
        public array $labels = [],
    ) {
    }
}
