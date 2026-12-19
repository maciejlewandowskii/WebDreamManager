<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\RegisterInvoicePayment;

use App\Domain\Invoicing\Entity\Invoice;
use DateTimeImmutable;

final readonly class RegisterInvoicePaymentCommand
{
    public function __construct(
        public Invoice $invoice,
        public string $amount,
        public DateTimeImmutable $paidAt,
    ) {
    }
}
