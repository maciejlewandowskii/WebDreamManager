<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\GenerateRecurringInvoiceCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.generate', attributes: ['priority' => -200])]
final readonly class LogGenerateRecurringInvoiceStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof GenerateRecurringInvoiceCommand);

        $recurringInvoice = $payload->recurringInvoice;
        $context          = [
            'recurring_invoice_id' => $recurringInvoice->getId(),
            'occurrence'           => $payload->occurrence->format('Y-m-d'),
        ];

        if ($payload->invoice === null) {
            $this->logSystem("Recurring invoice occurrence skipped (already billed): {$recurringInvoice->getName()}", 'invoices', $context);

            return $payload;
        }

        $this->logSystem(
            "Recurring invoice generated: #{$payload->invoice->getDisplayNumber()} from {$recurringInvoice->getName()}",
            'invoices',
            $context + ['invoice_id' => $payload->invoice->getId(), 'number' => $payload->invoice->getNumber(), 'issue_violations' => $payload->issueViolations],
        );

        return $payload;
    }
}
