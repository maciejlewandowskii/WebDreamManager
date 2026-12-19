<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Repository;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoiceStatus;

interface InvoiceRepositoryInterface
{
    public function findById(string $id): ?Invoice;

    public function findByNumber(string $number): ?Invoice;

    public function findByPaymentToken(string $token): ?Invoice;

    /** @return Invoice[] */
    public function findByCustomer(Customer $customer): array;

    /** @return Invoice[] */
    public function findByStatus(InvoiceStatus $status): array;

    /** @return Invoice[] */
    public function findAll(): array;

    /** @return Invoice[] */
    public function findFiltered(
        ?string $search,
        string $sortBy = 'issuedAt',
        string $sortDirection = 'DESC',
        int $offset = 0,
        int $limit = 0,
    ): array;

    public function countFiltered(?string $search): int;

    /** @return list<Invoice> */
    public function findSettleableAdvances(Customer $customer, string $currency, ?Invoice $forFinal = null): array;

    public function isSettledByFinal(Invoice $advance): bool;

    /** @return list<Invoice> */
    public function findCorrectionsOf(Invoice $invoice): array;

    public function save(Invoice $invoice, bool $flush = true): void;

    /** Forgets unsaved changes to loaded entities so that a later flush cannot persist them. */
    public function discardChanges(): void;

    public function remove(Invoice $invoice, bool $flush = true): void;
}
