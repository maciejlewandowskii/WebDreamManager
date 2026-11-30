<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\ChangeRecurringInvoiceStatus;

use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\Entity\RecurringInvoiceAction;
use App\Infrastructure\Pipeline\PipelineCommandInterface;

final readonly class ChangeRecurringInvoiceStatusCommand implements PipelineCommandInterface
{
    public function __construct(
        public RecurringInvoice $recurringInvoice,
        public RecurringInvoiceAction $action,
    ) {}

    public function getEntityToSave(): object
    {
        return $this->recurringInvoice;
    }
}
