<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\UpdateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\UpdateRecurringInvoice\UpdateRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Recurring\RecurringInvoiceDataMapper;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.update', attributes: ['priority' => 200])]
final readonly class ApplyRecurringInvoiceDataStage implements PipelineHandlerInterface
{
    public function __construct(
        private RecurringInvoiceDataMapper $mapper,
        private ClockInterface $clock,
    ) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof UpdateRecurringInvoiceCommand);

        $recurringInvoice = $payload->recurringInvoice;
        $signature        = $recurringInvoice->scheduleSignature();

        $this->mapper->apply($recurringInvoice, $payload->data);

        if ($signature !== $recurringInvoice->scheduleSignature()) {
            $recurringInvoice->reschedule($this->clock->now());
        }

        return $payload;
    }
}
