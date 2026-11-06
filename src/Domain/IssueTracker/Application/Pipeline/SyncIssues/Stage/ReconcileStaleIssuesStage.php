<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application\Pipeline\SyncIssues\Stage;

use App\Domain\IssueTracker\Application\Pipeline\SyncIssues\SyncIssuesCommand;
use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\IssueTracker\Repository\ExternalIssueRepositoryInterface;
use App\Domain\TimeTracking\Repository\TimeRecordRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.issue_tracker.sync', attributes: ['priority' => 150])]
final readonly class ReconcileStaleIssuesStage implements PipelineHandlerInterface
{
    public function __construct(
        private ExternalIssueRepositoryInterface $issues,
        private TimeRecordRepositoryInterface $timeRecords,
    ) {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof SyncIssuesCommand);

        if ($payload->isFailed()) {
            return $payload;
        }

        $type  = $payload->project->getTrackerType();
        $stale = [];
        foreach ($this->issues->findByProject($payload->project) as $issue) {
            $isCurrent = $issue->getTrackerType() === $type && isset($payload->remoteIssues[$issue->getExternalId()]);
            if (!$isCurrent && $issue->getStatus() !== IssueStatus::Unknown) {
                $stale[$issue->getId()] = $issue;
            }
        }

        if ($stale === []) {
            return $payload;
        }

        $tracked = $this->timeRecords->sumSpentHoursByExternalIssues(array_keys($stale));

        foreach ($stale as $id => $issue) {
            if (isset($tracked[$id])) {
                $issue->markRemovedFromTracker();
            } else {
                $this->issues->remove($issue, flush: false);
            }
            $payload->removed++;
        }

        return $payload;
    }
}
