<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Repository;

use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\Entity\RecurringInvoiceStatus;
use DateTimeImmutable;

interface RecurringInvoiceRepositoryInterface
{
    public function findById(string $id): ?RecurringInvoice;

    public function findForUpdate(string $id): ?RecurringInvoice;

    /** @return list<string> */
    public function findDueIds(DateTimeImmutable $today): array;

    /** @return RecurringInvoice[] */
    public function findFiltered(
        ?string $search,
        ?RecurringInvoiceStatus $status,
        ?string $customerId,
        int $offset = 0,
        int $limit = 0,
    ): array;

    public function countFiltered(?string $search, ?RecurringInvoiceStatus $status, ?string $customerId): int;

    public function save(RecurringInvoice $recurringInvoice, bool $flush = true): void;

    public function remove(RecurringInvoice $recurringInvoice, bool $flush = true): void;
}
