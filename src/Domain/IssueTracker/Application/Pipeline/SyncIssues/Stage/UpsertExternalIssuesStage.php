<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application\Pipeline\SyncIssues\Stage;

use App\Domain\IssueTracker\Application\Pipeline\SyncIssues\SyncIssuesCommand;
use App\Domain\IssueTracker\Entity\ExternalIssue;
use App\Domain\IssueTracker\Repository\ExternalIssueRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.issue_tracker.sync', attributes: ['priority' => 200])]
final readonly class UpsertExternalIssuesStage implements PipelineHandlerInterface
{
    public function __construct(private ExternalIssueRepositoryInterface $issues)
    {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof SyncIssuesCommand);

        if ($payload->isFailed()) {
            return $payload;
        }

        $project = $payload->project;
        $type    = $project->getTrackerType();

        foreach ($payload->remoteIssues as $remote) {
            $issue = $this->issues->findByExternalId($project, $type, $remote->externalId);

            if ($issue === null) {
                $issue = new ExternalIssue($project, $type, $remote);
                $payload->created++;
            } else {
                $issue->applyRemote($remote);
                $payload->updated++;
            }

            $this->issues->save($issue, flush: false);
        }

        return $payload;
    }
}
