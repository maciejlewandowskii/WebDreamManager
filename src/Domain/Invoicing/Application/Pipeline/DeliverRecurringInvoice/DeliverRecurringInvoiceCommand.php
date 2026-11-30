<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice;

use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoicePdfRecord;
use App\Domain\Invoicing\Entity\RecurringInvoiceRun;

final class DeliverRecurringInvoiceCommand
{
    public ?string $skipReason = null;

    public ?InvoicePdfRecord $pdf = null;

    public function __construct(
        public readonly RecurringInvoiceRun $run,
        public readonly Invoice $invoice,
    ) {}
}
