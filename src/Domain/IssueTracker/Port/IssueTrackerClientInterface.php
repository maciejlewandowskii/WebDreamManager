<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Port;

use App\Domain\IssueTracker\Entity\TrackerType;
use App\Domain\IssueTracker\ValueObject\NewIssue;
use App\Domain\IssueTracker\ValueObject\RemoteIssue;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.issue_tracker.client')]
interface IssueTrackerClientInterface
{
    public function getType(): TrackerType;

    public function isConfigured(): bool;

    /**
     * @return RemoteIssue[]
     * @throws IssueTrackerException
     */
    public function fetchIssues(string $resource): array;

    /** @throws IssueTrackerException */
    public function createIssue(string $resource, NewIssue $issue): RemoteIssue;
}
