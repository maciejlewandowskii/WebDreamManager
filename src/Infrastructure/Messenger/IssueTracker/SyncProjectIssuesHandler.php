<?php

declare(strict_types=1);

namespace App\Infrastructure\Messenger\IssueTracker;

use App\Domain\IssueTracker\Application\IssueTrackerClientRegistry;
use App\Domain\IssueTracker\Application\Pipeline\SyncIssues\SyncIssuesCommand;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SyncProjectIssuesHandler
{
    /** @param iterable<PipelineHandlerInterface> $syncHandlers */
    public function __construct(
        private readonly ProjectRepositoryInterface $projectRepository,
        private readonly IssueTrackerClientRegistry $registry,
        #[AutowireIterator('app.issue_tracker.sync')] private readonly iterable $syncHandlers,
    ) {}

    public function __invoke(SyncProjectIssuesMessage $message): void
    {
        $project = $this->projectRepository->findById($message->projectId);
        if ($project === null || !$this->registry->isAvailableFor($project)) {
            return;
        }

        new PipelineProcessor($this->syncHandlers)->run(new SyncIssuesCommand($project));
    }
}
