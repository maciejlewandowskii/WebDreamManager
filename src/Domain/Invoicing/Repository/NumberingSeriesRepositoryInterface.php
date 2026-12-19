<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Repository;

use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\NumberingSeries;
use DateTimeImmutable;

interface NumberingSeriesRepositoryInterface
{
    public function findById(string $id): ?NumberingSeries;

    /** @return list<NumberingSeries> */
    public function findAll(): array;

    /** @return list<NumberingSeries> */
    public function findActiveFor(InvoiceKind $kind): array;

    public function findDefaultFor(InvoiceKind $kind): ?NumberingSeries;

    public function reserveNext(NumberingSeries $series, DateTimeImmutable $date): int;

    public function save(NumberingSeries $series): void;
}
