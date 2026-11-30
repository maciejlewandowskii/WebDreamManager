<?php

declare(strict_types=1);

namespace App\Infrastructure\Messenger\RecurringInvoice;

final readonly class GenerateRecurringInvoiceMessage
{
    public function __construct(public string $recurringInvoiceId) {}
}
