<?php

declare(strict_types=1);

namespace App\UI\Component\IssueTracker;

use App\Domain\IssueTracker\Entity\ExternalIssue;
use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\IssueTracker\Repository\ExternalIssueRepositoryInterface;
use App\Domain\Project\Entity\Project;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Domain\TimeTracking\Repository\TimeRecordRepositoryInterface;
use App\UI\Component\LivePaginationTrait;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class IssueList
{
    use DefaultActionTrait;
    use LivePaginationTrait;

    private const int PER_PAGE = 25;

    #[LiveProp]
    public string $projectId = '';

    #[LiveProp]
    public int $limit = 0;

    #[LiveProp(writable: true)]
    public string $filterProjectId = '';

    #[LiveProp(writable: true)]
    public string $status = 'open';

    #[LiveProp(writable: true)]
    public string $search = '';

    /** @var array<string, float>|null */
    private ?array $hours = null;

    /** @var ExternalIssue[]|null */
    private ?array $issues = null;

    public function __construct(
        private readonly ExternalIssueRepositoryInterface $issueRepository,
        private readonly ProjectRepositoryInterface $projectRepository,
        private readonly TimeRecordRepositoryInterface $timeRecordRepository,
    ) {
    }

    public function isCompact(): bool
    {
        return $this->limit > 0;
    }

    public function isProjectScoped(): bool
    {
        return $this->projectId !== '';
    }

    /** @return ExternalIssue[] */
    public function getIssues(): array
    {
        if ($this->issues !== null) {
            return $this->issues;
        }

        $perPage = $this->isCompact() ? $this->limit : self::PER_PAGE;

        return $this->issues = $this->issueRepository->findFiltered(
            project: $this->resolveProject(),
            statuses: $this->resolveStatuses(),
            search: $this->search !== '' ? $this->search : null,
            offset: $this->isCompact() ? 0 : ($this->page - 1) * self::PER_PAGE,
            limit: $perPage,
        );
    }

    public function getTotal(): int
    {
        return $this->issueRepository->countFiltered(
            project: $this->resolveProject(),
            statuses: $this->resolveStatuses(),
            search: $this->search !== '' ? $this->search : null,
        );
    }

    public function getTrackedHours(ExternalIssue $issue): ?float
    {
        if ($this->hours === null) {
            $ids = array_map(static fn (ExternalIssue $i): string => $i->getId(), $this->getIssues());
            $this->hours = $this->timeRecordRepository->sumSpentHoursByExternalIssues($ids);
        }

        return $this->hours[$issue->getId()] ?? null;
    }

    /** @return Project[] */
    public function getProjects(): array
    {
        return $this->projectRepository->findWithTracker();
    }

    #[LiveAction]
    public function setStatus(#[LiveArg] string $status): void
    {
        $this->status = $status;
        $this->page   = 1;
    }

    private function resolveProject(): ?Project
    {
        $id = $this->projectId !== '' ? $this->projectId : $this->filterProjectId;

        return Uuid::isValid($id) ? $this->projectRepository->findById($id) : null;
    }

    /** @return IssueStatus[] */
    private function resolveStatuses(): array
    {
        return match ($this->status) {
            'open'   => IssueStatus::openCases(),
            'closed' => IssueStatus::closedCases(),
            default  => [],
        };
    }
}
