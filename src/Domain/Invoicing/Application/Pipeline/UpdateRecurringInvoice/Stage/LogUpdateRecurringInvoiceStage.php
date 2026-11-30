<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\UpdateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\UpdateRecurringInvoice\UpdateRecurringInvoiceCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.update', attributes: ['priority' => -200])]
final readonly class LogUpdateRecurringInvoiceStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof UpdateRecurringInvoiceCommand);

        $this->logUserAction(
            "Recurring invoice updated: {$payload->recurringInvoice->getName()}",
            'invoices',
            ['id' => $payload->recurringInvoice->getId()],
        );

        return $payload;
    }
}
