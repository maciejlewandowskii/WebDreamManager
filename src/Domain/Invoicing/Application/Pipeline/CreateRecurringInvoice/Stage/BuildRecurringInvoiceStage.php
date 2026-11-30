<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CreateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\CreateRecurringInvoice\CreateRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Recurring\RecurringInvoiceDataMapper;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.create', attributes: ['priority' => 200])]
final readonly class BuildRecurringInvoiceStage implements PipelineHandlerInterface
{
    public function __construct(
        private RecurringInvoiceDataMapper $mapper,
        private ClockInterface $clock,
    ) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof CreateRecurringInvoiceCommand);

        $recurringInvoice = $this->mapper->create($payload->data);
        $recurringInvoice->reschedule($this->clock->now());

        $payload->result = $recurringInvoice;

        return $payload;
    }
}
