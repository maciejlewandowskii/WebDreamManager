<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Infrastructure;

use App\Domain\Invoicing\Entity\Quote;
use App\Domain\IssueTracker\Entity\ExternalIssue;
use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\IssueTracker\Entity\TrackerType;
use App\Domain\IssueTracker\Repository\ExternalIssueRepositoryInterface;
use App\Domain\Project\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ExternalIssue> */
class DoctrineExternalIssueRepository extends ServiceEntityRepository implements ExternalIssueRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ExternalIssue::class);
    }

    public function findById(string $id): ?ExternalIssue
    {
        return $this->find($id);
    }

    public function findByProject(Project $project): array
    {
        return $this->findBy(['project' => $project]);
    }

    public function findByQuote(Quote $quote, Project $project, TrackerType $type): array
    {
        return $this->findBy(['quote' => $quote, 'project' => $project, 'trackerType' => $type]);
    }

    public function findByExternalId(Project $project, TrackerType $type, string $externalId): ?ExternalIssue
    {
        return $this->findOneBy(['project' => $project, 'trackerType' => $type, 'externalId' => $externalId]);
    }

    public function findFiltered(
        ?Project $project,
        array $statuses = [],
        ?string $search = null,
        int $offset = 0,
        int $limit = 0,
    ): array {
        $qb = $this->buildFilteredQuery($project, $statuses, $search)
            ->orderBy('p.name', 'ASC')
            ->addOrderBy('i.externalNumber', 'DESC')
            ->addOrderBy('i.title', 'ASC');

        if ($offset > 0) {
            $qb->setFirstResult($offset);
        }
        if ($limit > 0) {
            $qb->setMaxResults($limit);
        }

        /** @var ExternalIssue[] */
        return $qb->getQuery()->getResult();
    }

    public function countFiltered(?Project $project, array $statuses = [], ?string $search = null): int
    {
        return (int) $this->buildFilteredQuery($project, $statuses, $search)
            ->select('COUNT(i.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(ExternalIssue $issue, bool $flush = true): void
    {
        $this->getEntityManager()->persist($issue);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(ExternalIssue $issue, bool $flush = true): void
    {
        $this->getEntityManager()->remove($issue);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /** @param IssueStatus[] $statuses */
    private function buildFilteredQuery(?Project $project, array $statuses, ?string $search): QueryBuilder
    {
        $qb = $this->createQueryBuilder('i')
            ->innerJoin('i.project', 'p')
            ->andWhere('i.trackerType = p.trackerType');

        if ($project !== null) {
            $qb->andWhere('i.project = :project')->setParameter('project', $project);
        }

        if ($statuses !== []) {
            $statusValues = array_map(static fn (IssueStatus $status): string => $status->value, $statuses);
            $qb->andWhere('i.status IN (:statuses)')->setParameter('statuses', $statusValues);
        }

        if ($search === null || $search === '') {
            return $qb;
        }

        $number = ltrim($search, '#');
        if (ctype_digit($number)) {
            $qb->andWhere('LOWER(i.title) LIKE :search OR i.externalNumber = :number')
               ->setParameter('number', (int) $number);
        } else {
            $qb->andWhere('LOWER(i.title) LIKE :search');
        }
        $qb->setParameter('search', '%' . mb_strtolower($search) . '%');

        return $qb;
    }
}
