<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Repository;

use App\Domain\Invoicing\Entity\Quote;
use App\Domain\IssueTracker\Entity\ExternalIssue;
use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\IssueTracker\Entity\TrackerType;
use App\Domain\Project\Entity\Project;

interface ExternalIssueRepositoryInterface
{
    public function findById(string $id): ?ExternalIssue;

    /** @return ExternalIssue[] */
    public function findByProject(Project $project): array;

    /** @return ExternalIssue[] */
    public function findByQuote(Quote $quote, Project $project, TrackerType $type): array;

    public function findByExternalId(Project $project, TrackerType $type, string $externalId): ?ExternalIssue;

    /**
     * @param IssueStatus[] $statuses
     * @return ExternalIssue[]
     */
    public function findFiltered(
        ?Project $project,
        array $statuses = [],
        ?string $search = null,
        int $offset = 0,
        int $limit = 0,
    ): array;

    /** @param IssueStatus[] $statuses */
    public function countFiltered(?Project $project, array $statuses = [], ?string $search = null): int;

    public function save(ExternalIssue $issue, bool $flush = true): void;

    public function remove(ExternalIssue $issue, bool $flush = true): void;
}
