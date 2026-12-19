<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Infrastructure;

use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\NumberingSeries;
use App\Domain\Invoicing\Repository\NumberingSeriesRepositoryInterface;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use RuntimeException;

/**
 * @extends ServiceEntityRepository<NumberingSeries>
 */
final class DoctrineNumberingSeriesRepository extends ServiceEntityRepository implements NumberingSeriesRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NumberingSeries::class);
    }

    public function findById(string $id): ?NumberingSeries
    {
        return $this->find($id);
    }

    public function findAll(): array
    {
        /** @var list<NumberingSeries> $series */
        $series = $this->createQueryBuilder('s')
            ->orderBy('s.isDefault', 'DESC')
            ->addOrderBy('s.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $series;
    }

    public function findActiveFor(InvoiceKind $kind): array
    {
        $active = $this->findBy(['active' => true], ['isDefault' => 'DESC', 'name' => 'ASC']);
        $matching = array_filter($active, static fn (NumberingSeries $series): bool => $series->appliesTo($kind));

        return array_values($matching);
    }

    public function findDefaultFor(InvoiceKind $kind): ?NumberingSeries
    {
        $candidates = $this->findActiveFor($kind);
        $dedicated  = array_find($candidates, static fn (NumberingSeries $series): bool => $series->getKind() === $kind && $series->isDefault());
        $generic    = array_find($candidates, static fn (NumberingSeries $series): bool => $series->isDefault());

        return $dedicated ?? $generic ?? $candidates[0] ?? null;
    }

    public function reserveNext(NumberingSeries $series, DateTimeImmutable $date): int
    {
        $next = $this->getEntityManager()->getConnection()->fetchOne(
            'INSERT INTO invoice_numbering_counters (series_id, period_key, last_number) VALUES (:series, :period, 1)
             ON CONFLICT (series_id, period_key) DO UPDATE SET last_number = invoice_numbering_counters.last_number + 1
             RETURNING last_number',
            ['series' => $series->getId(), 'period' => $series->periodKey($date)],
        );

        if (!is_numeric($next)) {
            throw new RuntimeException('Could not reserve the next invoice number.');
        }

        return (int) $next;
    }

    public function save(NumberingSeries $series): void
    {
        $em = $this->getEntityManager();
        if ($series->isDefault()) {
            foreach ($this->findBy(['isDefault' => true]) as $other) {
                if ($other !== $series && $other->getKind() === $series->getKind()) {
                    $other->setDefault(false);
                }
            }
        }

        $em->persist($series);
        $em->flush();
    }
}
