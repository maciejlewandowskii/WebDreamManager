<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\ChangeRecurringInvoiceStatus\Stage;

use App\Domain\Invoicing\Application\Pipeline\ChangeRecurringInvoiceStatus\ChangeRecurringInvoiceStatusCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.change_status', attributes: ['priority' => -200])]
final readonly class LogChangeRecurringInvoiceStatusStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof ChangeRecurringInvoiceStatusCommand);

        $this->logUserAction(
            "Recurring invoice {$payload->action->value}: {$payload->recurringInvoice->getName()}",
            'invoices',
            ['id' => $payload->recurringInvoice->getId(), 'status' => $payload->recurringInvoice->getStatus()->value],
        );

        return $payload;
    }
}
