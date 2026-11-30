<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Infrastructure;

use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\Entity\RecurringInvoiceRun;
use App\Domain\Invoicing\Repository\RecurringInvoiceRunRepositoryInterface;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RecurringInvoiceRun>
 */
final class DoctrineRecurringInvoiceRunRepository extends ServiceEntityRepository implements RecurringInvoiceRunRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RecurringInvoiceRun::class);
    }

    public function findById(string $id): ?RecurringInvoiceRun
    {
        return $this->find($id);
    }

    public function existsFor(RecurringInvoice $recurringInvoice, DateTimeImmutable $occurrenceDate): bool
    {
        $count = (int) $this->createQueryBuilder('run')
            ->select('COUNT(run.id)')
            ->where('run.recurringInvoice = :recurringInvoice')
            ->andWhere('run.occurrenceDate = :occurrenceDate')
            ->setParameter('recurringInvoice', $recurringInvoice)
            ->setParameter('occurrenceDate', $occurrenceDate->format('Y-m-d'))
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    public function findByRecurringInvoice(RecurringInvoice $recurringInvoice): array
    {
        return $this->createQueryBuilder('run')
            ->leftJoin('run.invoice', 'i')
            ->addSelect('i')
            ->where('run.recurringInvoice = :recurringInvoice')
            ->setParameter('recurringInvoice', $recurringInvoice)
            ->orderBy('run.occurrenceDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function save(RecurringInvoiceRun $run, bool $flush = true): void
    {
        $this->getEntityManager()->persist($run);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
