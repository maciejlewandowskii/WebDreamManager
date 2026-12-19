<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\DeliverRecurringInvoiceCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.deliver', attributes: ['priority' => -200])]
final readonly class LogDeliverRecurringInvoiceStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof DeliverRecurringInvoiceCommand);

        $context = ['invoice_id' => $payload->invoice->getId(), 'run_id' => $payload->run->getId()];

        if ($payload->skipReason !== null) {
            $this->logSystem("Recurring invoice #{$payload->invoice->getDisplayNumber()} not emailed: {$payload->skipReason}", 'invoices', $context);

            return $payload;
        }

        $this->logSystem("Recurring invoice #{$payload->invoice->getDisplayNumber()} emailed to customer", 'invoices', $context);

        return $payload;
    }
}
