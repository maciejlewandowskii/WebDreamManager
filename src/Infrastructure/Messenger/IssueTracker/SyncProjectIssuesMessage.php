<?php

declare(strict_types=1);

namespace App\Infrastructure\Messenger\IssueTracker;

final readonly class SyncProjectIssuesMessage
{
    public function __construct(public string $projectId)
    {
    }
}
