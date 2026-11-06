<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application\Pipeline\SyncIssues;

use App\Domain\IssueTracker\ValueObject\RemoteIssue;
use App\Domain\Project\Entity\Project;

final class SyncIssuesCommand
{
    /** @var array<string, RemoteIssue> */
    public array $remoteIssues = [];

    public int $created = 0;

    public int $updated = 0;

    public int $removed = 0;

    public ?string $error = null;

    public function __construct(public readonly Project $project)
    {
    }

    public function isFailed(): bool
    {
        return $this->error !== null;
    }

    public function getSyncedCount(): int
    {
        return $this->created + $this->updated;
    }
}
