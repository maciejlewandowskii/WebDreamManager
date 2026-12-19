<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Port;

use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\ValueObject\VatRate;

interface InvoicingDefaultsInterface
{
    public const int MAX_PAYMENT_DAYS = 365;

    public function currency(): string;

    /** @return non-empty-list<string> */
    public function currencies(): array;

    /** @return non-empty-list<string> */
    public function units(): array;

    public function vatRate(): VatRate;

    public function language(): DocumentLanguage;

    public function paymentDays(): int;
}
