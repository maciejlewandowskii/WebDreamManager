<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\GenerateRecurringInvoiceCommand;
use App\Domain\Invoicing\Port\RecurringInvoiceDeliveryQueueInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.generate', attributes: ['priority' => 50])]
final readonly class QueueRecurringInvoiceDeliveryStage implements PipelineHandlerInterface
{
    public function __construct(private RecurringInvoiceDeliveryQueueInterface $deliveryQueue) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof GenerateRecurringInvoiceCommand);

        if ($payload->run !== null && $payload->issueViolations === [] && $payload->recurringInvoice->shouldDeliverByEmail()) {
            $this->deliveryQueue->queue($payload->run->getId());
        }

        return $payload;
    }
}
