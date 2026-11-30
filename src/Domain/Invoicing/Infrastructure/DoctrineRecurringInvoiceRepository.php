<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Infrastructure;

use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\Entity\RecurringInvoiceStatus;
use App\Domain\Invoicing\Repository\RecurringInvoiceRepositoryInterface;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RecurringInvoice>
 */
final class DoctrineRecurringInvoiceRepository extends ServiceEntityRepository implements RecurringInvoiceRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RecurringInvoice::class);
    }

    public function findById(string $id): ?RecurringInvoice
    {
        return $this->find($id);
    }

    public function findForUpdate(string $id): ?RecurringInvoice
    {
        /** @var RecurringInvoice|null $result */
        $result = $this->createQueryBuilder('r')
            ->where('r.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();

        return $result;
    }

    public function findDueIds(DateTimeImmutable $today): array
    {
        $dueRecurringInvoices = $this->createQueryBuilder('r')
            ->where('r.status = :status')
            ->andWhere('r.nextRunDate IS NOT NULL')
            ->andWhere('r.nextRunDate <= :today')
            ->setParameter('status', RecurringInvoiceStatus::Active->value)
            ->setParameter('today', $today->format('Y-m-d'))
            ->orderBy('r.nextRunDate', 'ASC')
            ->getQuery()
            ->getResult();

        $ids = [];
        foreach ($dueRecurringInvoices as $recurringInvoice) {
            $ids[] = $recurringInvoice->getId();
        }

        return $ids;
    }

    public function findFiltered(
        ?string $search,
        ?RecurringInvoiceStatus $status,
        ?string $customerId,
        int $offset = 0,
        int $limit = 0,
    ): array {
        $qb = $this->filteredQuery($search, $status, $customerId)
            ->addSelect('c')
            ->addOrderBy('r.status', 'ASC')
            ->addOrderBy('r.nextRunDate', 'ASC')
            ->addOrderBy('r.name', 'ASC');

        if ($offset > 0) {
            $qb->setFirstResult($offset);
        }

        if ($limit > 0) {
            $qb->setMaxResults($limit);
        }

        return $qb->getQuery()->getResult();
    }

    public function countFiltered(?string $search, ?RecurringInvoiceStatus $status, ?string $customerId): int
    {
        return (int) $this->filteredQuery($search, $status, $customerId)
            ->select('COUNT(r.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(RecurringInvoice $recurringInvoice, bool $flush = true): void
    {
        $this->getEntityManager()->persist($recurringInvoice);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(RecurringInvoice $recurringInvoice, bool $flush = true): void
    {
        $this->getEntityManager()->remove($recurringInvoice);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    private function filteredQuery(?string $search, ?RecurringInvoiceStatus $status, ?string $customerId): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r')->leftJoin('r.customer', 'c');

        if ($search !== null) {
            $qb->andWhere('LOWER(r.name) LIKE :search OR LOWER(c.name) LIKE :search')
               ->setParameter('search', '%' . mb_strtolower(addcslashes($search, '%_')) . '%');
        }

        if ($status !== null) {
            $qb->andWhere('r.status = :status')
               ->setParameter('status', $status->value);
        }

        if ($customerId !== null) {
            $qb->andWhere('c.id = :customerId')
               ->setParameter('customerId', $customerId);
        }

        return $qb;
    }
}
