<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Port;

interface RecurringInvoiceDeliveryQueueInterface
{
    public function queue(string $runId): void;
}
