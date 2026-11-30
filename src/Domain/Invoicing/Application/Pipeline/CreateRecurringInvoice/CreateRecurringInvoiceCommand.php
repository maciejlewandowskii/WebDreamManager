<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CreateRecurringInvoice;

use App\Domain\Invoicing\Application\Data\RecurringInvoiceData;
use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Infrastructure\Pipeline\PipelineCommandInterface;

final class CreateRecurringInvoiceCommand implements PipelineCommandInterface
{
    public ?RecurringInvoice $result = null;

    public function __construct(public readonly RecurringInvoiceData $data) {}

    public function getEntityToSave(): object
    {
        assert($this->result !== null);

        return $this->result;
    }
}
