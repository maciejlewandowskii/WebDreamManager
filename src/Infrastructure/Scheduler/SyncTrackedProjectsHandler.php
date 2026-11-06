<?php

declare(strict_types=1);

namespace App\Infrastructure\Scheduler;

use App\Domain\IssueTracker\Application\IssueTrackerClientRegistry;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Infrastructure\Messenger\IssueTracker\SyncProjectIssuesMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final class SyncTrackedProjectsHandler
{
    public function __construct(
        private readonly ProjectRepositoryInterface $projectRepository,
        private readonly IssueTrackerClientRegistry $registry,
        private readonly MessageBusInterface $bus,
    ) {}

    public function __invoke(SyncTrackedProjectsMessage $message): void
    {
        foreach ($this->projectRepository->findWithTracker() as $project) {
            if ($this->registry->isAvailableFor($project)) {
                $this->bus->dispatch(new SyncProjectIssuesMessage($project->getId()));
            }
        }
    }
}
