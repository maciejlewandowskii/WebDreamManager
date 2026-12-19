<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice;

use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\Entity\RecurringInvoiceRun;
use App\Domain\Invoicing\ValueObject\BillingPeriod;
use DateTimeImmutable;

final class GenerateRecurringInvoiceCommand
{
    public ?BillingPeriod $period = null;

    public bool $alreadyBilled = false;

    public ?Invoice $invoice = null;

    public ?RecurringInvoiceRun $run = null;

    /** @var list<string> */
    public array $issueViolations = [];

    public function __construct(
        public readonly RecurringInvoice $recurringInvoice,
        public readonly DateTimeImmutable $occurrence,
        public readonly DateTimeImmutable $issueDate,
    ) {}
}
