<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\DeliverRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\SendInvoiceEmail\SendInvoiceEmailCommand;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

#[AutoconfigureTag('app.recurring_invoice.deliver', attributes: ['priority' => 200])]
final readonly class SendRecurringInvoiceEmailStage implements PipelineHandlerInterface
{
    /** @param iterable<PipelineHandlerInterface> $sendEmailHandlers */
    public function __construct(
        #[AutowireIterator('app.invoice.send_email')] private iterable $sendEmailHandlers,
    ) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof DeliverRecurringInvoiceCommand);

        if ($payload->skipReason !== null) {
            return $payload;
        }

        new PipelineProcessor($this->sendEmailHandlers)->run(
            new SendInvoiceEmailCommand($payload->invoice, $payload->pdf?->getId()),
        );

        return $payload;
    }
}
