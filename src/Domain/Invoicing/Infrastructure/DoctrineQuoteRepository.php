<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Infrastructure;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Invoicing\Entity\Quote;
use App\Domain\Invoicing\Entity\QuoteItem;
use App\Domain\Invoicing\Entity\QuoteStatus;
use App\Domain\Invoicing\Repository\QuoteRepositoryInterface;
use App\Infrastructure\Listing\ListCriteria;
use App\Infrastructure\Listing\ListCriteriaQueryTrait;
use App\Infrastructure\Listing\ListQueryFields;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Quote>
 */
final class DoctrineQuoteRepository extends ServiceEntityRepository implements QuoteRepositoryInterface
{
    use ListCriteriaQueryTrait;

    private const string NET_TOTAL = '(SELECT COALESCE(SUM({alias}.quantity * {alias}.unitPrice), 0) FROM ' . QuoteItem::class . ' {alias} WHERE {alias}.quote = q)';

    private const string GROSS_TOTAL = '(SELECT COALESCE(SUM({alias}.quantity * {alias}.unitPrice * (1 + {alias}.taxRate / 100)), 0) FROM ' . QuoteItem::class . ' {alias} WHERE {alias}.quote = q)';

    private const SORT_FIELDS = [
        'number'     => 'q.number',
        'customer'   => 'c.name',
        'createdAt'  => 'q.createdAt',
        'issuedAt'   => 'q.issuedAt',
        'validUntil' => 'q.validUntil',
        'netTotal'   => self::NET_TOTAL,
        'grossTotal' => self::GROSS_TOTAL,
        'status'     => 'q.status',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Quote::class);
    }

    public function findById(string $id): ?Quote
    {
        return $this->find($id);
    }

    public function findByNumber(string $number): ?Quote
    {
        return $this->findOneBy(['number' => $number]);
    }

    public function findByCustomer(Customer $customer): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.customer = :customer')
            ->setParameter('customer', $customer)
            ->orderBy('q.issuedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(QuoteStatus $status): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.status = :status')
            ->setParameter('status', $status->value)
            ->orderBy('q.issuedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAll(): array
    {
        return $this->createQueryBuilder('q')
            ->leftJoin('q.customer', 'c')
            ->addSelect('c')
            ->orderBy('q.issuedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findFiltered(ListCriteria $criteria): array
    {
        $fields = $this->listQueryFields();
        $qb = $this->createQueryBuilder('q')
            ->leftJoin('q.customer', 'c')
            ->addSelect('c');

        $this->applyListFilters($qb, $criteria, $fields);
        $this->applyListSorting($qb, $criteria, $fields);
        $this->applyListPagination($qb, $criteria);

        return $qb->getQuery()->getResult();
    }

    public function countFiltered(ListCriteria $criteria): int
    {
        $qb = $this->createQueryBuilder('q')
            ->select('COUNT(q.id)')
            ->leftJoin('q.customer', 'c');

        $this->applyListFilters($qb, $criteria, $this->listQueryFields());

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function listQueryFields(): ListQueryFields
    {
        return new ListQueryFields(
            search: ['q.number'],
            fuzzySearch: ['c.name'],
            sort: self::SORT_FIELDS,
            defaultSortBy: 'createdAt',
            status: 'q.status',
            customer: 'q.customer',
            project: 'q.project',
            dates: ['issuedAt' => 'q.issuedAt', 'validUntil' => 'q.validUntil'],
            amount: self::GROSS_TOTAL,
        );
    }

    public function getNextNumber(): string
    {
        $year  = date('Y');
        $count = (int) $this->createQueryBuilder('q')
            ->select('COUNT(q.id)')
            ->where('q.number LIKE :prefix')
            ->setParameter('prefix', 'QT/' . $year . '/%')
            ->getQuery()
            ->getSingleScalarResult();

        return sprintf('QT/%s/%04d', $year, $count + 1);
    }

    public function save(Quote $quote, bool $flush = true): void
    {
        $this->getEntityManager()->persist($quote);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Quote $quote, bool $flush = true): void
    {
        $this->getEntityManager()->remove($quote);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
