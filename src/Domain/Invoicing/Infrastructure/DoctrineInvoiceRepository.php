<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Infrastructure;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoiceItem;
use App\Domain\Invoicing\Entity\InvoiceStatus;
use App\Domain\Invoicing\Repository\InvoiceRepositoryInterface;
use App\Infrastructure\Listing\ListCriteria;
use App\Infrastructure\Listing\ListCriteriaQueryTrait;
use App\Infrastructure\Listing\ListQueryFields;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Invoice>
 */
final class DoctrineInvoiceRepository extends ServiceEntityRepository implements InvoiceRepositoryInterface
{
    use ListCriteriaQueryTrait;

    private const string NET_TOTAL = '(SELECT COALESCE(SUM({alias}.quantity * {alias}.unitPrice), 0) FROM ' . InvoiceItem::class . ' {alias} WHERE {alias}.invoice = i)';

    private const string GROSS_TOTAL = '(SELECT COALESCE(SUM({alias}.quantity * {alias}.unitPrice * (1 + {alias}.taxRate / 100)), 0) FROM ' . InvoiceItem::class . ' {alias} WHERE {alias}.invoice = i)';

    private const SORT_FIELDS = [
        'number'     => 'i.number',
        'customer'   => 'c.name',
        'issuedAt'   => 'i.issuedAt',
        'dueAt'      => 'i.dueAt',
        'netTotal'   => self::NET_TOTAL,
        'grossTotal' => self::GROSS_TOTAL,
        'status'     => 'i.status',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Invoice::class);
    }

    public function findById(string $id): ?Invoice
    {
        return $this->find($id);
    }

    public function findByNumber(string $number): ?Invoice
    {
        return $this->findOneBy(['number' => $number]);
    }

    public function findByPaymentToken(string $token): ?Invoice
    {
        return $this->findOneBy(['paymentToken' => $token]);
    }

    public function findByCustomer(Customer $customer): array
    {
        return $this->createQueryBuilder('i')
            ->where('i.customer = :customer')
            ->setParameter('customer', $customer)
            ->orderBy('i.issuedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(InvoiceStatus $status): array
    {
        return $this->createQueryBuilder('i')
            ->where('i.status = :status')
            ->setParameter('status', $status->value)
            ->orderBy('i.issuedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAll(): array
    {
        return $this->createQueryBuilder('i')
            ->leftJoin('i.customer', 'c')
            ->addSelect('c')
            ->orderBy('i.issuedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findFiltered(ListCriteria $criteria): array
    {
        $fields = $this->listQueryFields();
        $qb = $this->createQueryBuilder('i')
            ->leftJoin('i.customer', 'c')
            ->addSelect('c');

        $this->applyListFilters($qb, $criteria, $fields);
        $this->applyListSorting($qb, $criteria, $fields);
        $this->applyListPagination($qb, $criteria);

        return $qb->getQuery()->getResult();
    }

    public function countFiltered(ListCriteria $criteria): int
    {
        $qb = $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->leftJoin('i.customer', 'c');

        $this->applyListFilters($qb, $criteria, $this->listQueryFields());

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    private function listQueryFields(): ListQueryFields
    {
        return new ListQueryFields(
            search: ['i.number'],
            fuzzySearch: ['c.name'],
            sort: self::SORT_FIELDS,
            defaultSortBy: 'issuedAt',
            status: 'i.status',
            customer: 'i.customer',
            project: 'i.project',
            dates: ['issuedAt' => 'i.issuedAt', 'dueAt' => 'i.dueAt'],
            amount: self::GROSS_TOTAL,
        );
    }

    public function getNextNumber(): string
    {
        $year  = date('Y');
        $count = (int) $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->where('i.number LIKE :prefix')
            ->setParameter('prefix', 'INV/' . $year . '/%')
            ->getQuery()
            ->getSingleScalarResult();

        return sprintf('INV/%s/%04d', $year, $count + 1);
    }

    public function save(Invoice $invoice, bool $flush = true): void
    {
        $this->getEntityManager()->persist($invoice);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Invoice $invoice, bool $flush = true): void
    {
        $this->getEntityManager()->remove($invoice);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
