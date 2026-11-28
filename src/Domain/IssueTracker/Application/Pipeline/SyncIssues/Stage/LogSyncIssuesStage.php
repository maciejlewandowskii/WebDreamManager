<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application\Pipeline\SyncIssues\Stage;

use App\Domain\IssueTracker\Application\Pipeline\SyncIssues\SyncIssuesCommand;
use App\Domain\Logging\Entity\LogLevel;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.issue_tracker.sync', attributes: ['priority' => -200])]
final readonly class LogSyncIssuesStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof SyncIssuesCommand);

        $project = $payload->project;
        $tracker = $project->getTrackerType()->label();
        $context = [
            'project_id' => $project->getId(),
            'tracker'    => $project->getTrackerType()->value,
            'created'    => $payload->created,
            'updated'    => $payload->updated,
            'removed'    => $payload->removed,
            'error'      => $payload->error,
        ];

        if ($payload->isFailed()) {
            $this->logger->system(LogLevel::Warning, "Issue sync failed for project {$project->getName()} from {$tracker}", 'issue_tracker', $context);

            return $payload;
        }

        $message = "Issues synced for project {$project->getName()} from {$tracker}";
        if ($this->currentUserId() === null) {
            $this->logSystem($message, 'issue_tracker', $context);
        } else {
            $this->logUserAction($message, 'issue_tracker', $context);
        }

        return $payload;
    }
}
