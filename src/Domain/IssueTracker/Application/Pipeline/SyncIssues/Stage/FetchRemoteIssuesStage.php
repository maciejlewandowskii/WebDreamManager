<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application\Pipeline\SyncIssues\Stage;

use App\Domain\IssueTracker\Application\IssueTrackerClientRegistry;
use App\Domain\IssueTracker\Application\Pipeline\SyncIssues\SyncIssuesCommand;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.issue_tracker.sync', attributes: ['priority' => 300])]
final readonly class FetchRemoteIssuesStage implements PipelineHandlerInterface
{
    public function __construct(private IssueTrackerClientRegistry $registry)
    {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof SyncIssuesCommand);

        $project  = $payload->project;
        $resource = (string) $project->getTrackerResource();

        try {
            $remoteIssues = $this->registry->forProject($project)->fetchIssues($resource);
        } catch (IssueTrackerException $e) {
            $payload->error = $e->getMessage();

            return $payload;
        }

        foreach ($remoteIssues as $remote) {
            if ($remote->externalId !== '') {
                $payload->remoteIssues[$remote->externalId] = $remote;
            }
        }

        return $payload;
    }
}
