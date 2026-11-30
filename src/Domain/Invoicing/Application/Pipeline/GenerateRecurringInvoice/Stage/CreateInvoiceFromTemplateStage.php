<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\CreateInvoice\CreateInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\GenerateRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Recurring\RecurringInvoiceDraftFactory;
use App\Domain\Invoicing\Entity\InvoiceStatus;
use App\Domain\Invoicing\Entity\RecurringIssueMode;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

#[AutoconfigureTag('app.recurring_invoice.generate', attributes: ['priority' => 200])]
final readonly class CreateInvoiceFromTemplateStage implements PipelineHandlerInterface
{
    /** @param iterable<PipelineHandlerInterface> $createInvoiceHandlers */
    public function __construct(
        private RecurringInvoiceDraftFactory $draftFactory,
        #[AutowireIterator('app.invoice.create')] private iterable $createInvoiceHandlers,
    ) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof GenerateRecurringInvoiceCommand);
        assert($payload->period !== null);

        if ($payload->alreadyBilled) {
            return $payload;
        }

        $command = new CreateInvoiceCommand(
            $this->draftFactory->invoiceData($payload->recurringInvoice, $payload->period, $payload->issueDate),
        );
        new PipelineProcessor($this->createInvoiceHandlers)->run($command);
        assert($command->result !== null);

        if ($payload->recurringInvoice->getIssueMode() === RecurringIssueMode::Issue) {
            $command->result->setStatus(InvoiceStatus::Issued);
        }

        $payload->invoice = $command->result;

        return $payload;
    }
}
