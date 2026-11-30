<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\DeliverRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\GenerateInvoicePdf\GenerateInvoicePdfCommand;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

#[AutoconfigureTag('app.recurring_invoice.deliver', attributes: ['priority' => 300])]
final readonly class GenerateRecurringInvoicePdfStage implements PipelineHandlerInterface
{
    /** @param iterable<PipelineHandlerInterface> $generatePdfHandlers */
    public function __construct(
        #[AutowireIterator('app.invoice.generate_pdf')] private iterable $generatePdfHandlers,
    ) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof DeliverRecurringInvoiceCommand);

        if ($payload->skipReason !== null) {
            return $payload;
        }

        $command = new GenerateInvoicePdfCommand($payload->invoice);
        new PipelineProcessor($this->generatePdfHandlers)->run($command);
        $payload->pdf = $command->result;

        return $payload;
    }
}
