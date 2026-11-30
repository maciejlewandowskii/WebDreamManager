<?php

declare(strict_types=1);

namespace App\Infrastructure\Messenger\RecurringInvoice;

final readonly class DeliverRecurringInvoiceMessage
{
    public function __construct(public string $runId) {}
}
