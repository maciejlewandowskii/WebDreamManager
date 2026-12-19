<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CancelInvoice;

use App\Domain\Invoicing\Entity\Invoice;

final readonly class CancelInvoiceCommand
{
    public function __construct(public Invoice $invoice)
    {
    }
}
