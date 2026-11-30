<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeleteRecurringInvoice;

use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Infrastructure\Pipeline\HasRemovableEntity;

final readonly class DeleteRecurringInvoiceCommand implements HasRemovableEntity
{
    public function __construct(public RecurringInvoice $recurringInvoice) {}

    public function getEntityToRemove(): object
    {
        return $this->recurringInvoice;
    }
}
