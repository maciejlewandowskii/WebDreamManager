<?php

declare(strict_types=1);

namespace App\Infrastructure\Messenger\RecurringInvoice;

use App\Domain\Invoicing\Application\Recurring\RecurringInvoiceGenerator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class GenerateRecurringInvoiceHandler
{
    public function __construct(private RecurringInvoiceGenerator $generator) {}

    public function __invoke(GenerateRecurringInvoiceMessage $message): void
    {
        $this->generator->generateDue($message->recurringInvoiceId);
    }
}
