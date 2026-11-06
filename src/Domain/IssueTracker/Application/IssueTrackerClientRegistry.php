<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application;

use App\Domain\Integration\Application\IntegrationStatusService;
use App\Domain\IssueTracker\Port\IssueTrackerClientInterface;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\Project\Entity\Project;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class IssueTrackerClientRegistry
{
    /** @var array<string, IssueTrackerClientInterface> */
    private array $clients;

    /** @param iterable<IssueTrackerClientInterface> $clients */
    public function __construct(
        #[AutowireIterator('app.issue_tracker.client')] iterable $clients,
        private IntegrationStatusService $integrations,
    ) {
        $indexed = [];
        foreach ($clients as $client) {
            $indexed[$client->getType()->value] = $client;
        }
        $this->clients = $indexed;
    }

    public function isAvailableFor(Project $project): bool
    {
        return $this->resolve($project) !== null;
    }

    /** @throws IssueTrackerException */
    public function forProject(Project $project): IssueTrackerClientInterface
    {
        return $this->resolve($project) ?? throw IssueTrackerException::notConfigured($project->getTrackerType());
    }

    private function resolve(Project $project): ?IssueTrackerClientInterface
    {
        $type   = $project->getTrackerType();
        $client = $this->clients[$type->value] ?? null;

        if (!$project->hasTracker() || $client === null || !$this->integrations->isEnabled($type->value)) {
            return null;
        }

        return $client->isConfigured() ? $client : null;
    }
}
