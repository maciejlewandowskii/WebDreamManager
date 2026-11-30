<?php

declare(strict_types=1);

namespace App\Infrastructure\Messenger\RecurringInvoice;

use App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\DeliverRecurringInvoiceCommand;
use App\Domain\Invoicing\Repository\RecurringInvoiceRunRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class DeliverRecurringInvoiceHandler
{
    /** @param iterable<PipelineHandlerInterface> $deliverHandlers */
    public function __construct(
        private RecurringInvoiceRunRepositoryInterface $runRepository,
        #[AutowireIterator('app.recurring_invoice.deliver')] private iterable $deliverHandlers,
    ) {}

    public function __invoke(DeliverRecurringInvoiceMessage $message): void
    {
        $run     = $this->runRepository->findById($message->runId);
        $invoice = $run?->getInvoice();
        if ($run === null || $invoice === null || $run->getDeliveredAt() !== null) {
            return;
        }

        new PipelineProcessor($this->deliverHandlers)->run(new DeliverRecurringInvoiceCommand($run, $invoice));
    }
}
