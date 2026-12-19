<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\IssueInvoice;

use App\Domain\Invoicing\Entity\Invoice;

final readonly class IssueInvoiceCommand
{
    public function __construct(
        public Invoice $invoice,
        public ?string $issuerName = null,
    ) {
    }
}
