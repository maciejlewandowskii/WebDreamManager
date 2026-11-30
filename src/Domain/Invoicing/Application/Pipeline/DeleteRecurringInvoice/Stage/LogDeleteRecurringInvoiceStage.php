<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeleteRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\DeleteRecurringInvoice\DeleteRecurringInvoiceCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.delete', attributes: ['priority' => 200])]
final readonly class LogDeleteRecurringInvoiceStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof DeleteRecurringInvoiceCommand);

        $this->logUserAction(
            "Recurring invoice deleted: {$payload->recurringInvoice->getName()}",
            'invoices',
            ['id' => $payload->recurringInvoice->getId()],
        );

        return $payload;
    }
}
