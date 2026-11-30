<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\UpdateRecurringInvoice;

use App\Domain\Invoicing\Application\Data\RecurringInvoiceData;
use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Infrastructure\Pipeline\PipelineCommandInterface;

final readonly class UpdateRecurringInvoiceCommand implements PipelineCommandInterface
{
    public function __construct(
        public RecurringInvoice $recurringInvoice,
        public RecurringInvoiceData $data,
    ) {}

    public function getEntityToSave(): object
    {
        return $this->recurringInvoice;
    }
}
