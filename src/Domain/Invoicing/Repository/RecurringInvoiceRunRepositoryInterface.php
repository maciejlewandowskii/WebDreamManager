<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Repository;

use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\Entity\RecurringInvoiceRun;
use DateTimeImmutable;

interface RecurringInvoiceRunRepositoryInterface
{
    public function findById(string $id): ?RecurringInvoiceRun;

    public function existsFor(RecurringInvoice $recurringInvoice, DateTimeImmutable $occurrenceDate): bool;

    /** @return RecurringInvoiceRun[] */
    public function findByRecurringInvoice(RecurringInvoice $recurringInvoice): array;

    public function save(RecurringInvoiceRun $run, bool $flush = true): void;
}
