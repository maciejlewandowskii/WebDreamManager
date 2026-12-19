<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\Stage;

use App\Domain\Integration\Application\IntegrationStatusService;
use App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\DeliverRecurringInvoiceCommand;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Domain\Invoicing\Entity\InvoiceStatus;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.deliver', attributes: ['priority' => 400])]
final readonly class CheckRecurringInvoiceDeliverabilityStage implements PipelineHandlerInterface
{
    public function __construct(private IntegrationStatusService $integrations) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof DeliverRecurringInvoiceCommand);

        $invoice = $payload->invoice;

        $payload->skipReason = match (true) {
            $invoice->isDraft() || $invoice->getStatus() === InvoiceStatus::Cancelled => 'Invoice is not issued.',
            !$this->integrations->isEnabled('mail')                    => 'Mail integration is disabled.',
            $payload->invoice->getCustomer()->getEmail() === null      => 'Customer has no email address.',
            default                                                    => null,
        };

        return $payload;
    }
}
