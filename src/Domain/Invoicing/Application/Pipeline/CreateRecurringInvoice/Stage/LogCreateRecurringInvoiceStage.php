<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CreateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\CreateRecurringInvoice\CreateRecurringInvoiceCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.create', attributes: ['priority' => -200])]
final readonly class LogCreateRecurringInvoiceStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof CreateRecurringInvoiceCommand);
        assert($payload->result !== null);

        $this->logUserAction(
            "Recurring invoice created: {$payload->result->getName()}",
            'invoices',
            ['id' => $payload->result->getId(), 'customer' => $payload->result->getCustomer()->getName()],
        );

        return $payload;
    }
}
