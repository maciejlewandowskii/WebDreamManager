<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\ChangeRecurringInvoiceStatus\Stage;

use App\Domain\Invoicing\Application\Pipeline\ChangeRecurringInvoiceStatus\ChangeRecurringInvoiceStatusCommand;
use App\Domain\Invoicing\Entity\RecurringInvoiceAction;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.change_status', attributes: ['priority' => 200])]
final readonly class ApplyRecurringInvoiceStatusStage implements PipelineHandlerInterface
{
    public function __construct(private ClockInterface $clock) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof ChangeRecurringInvoiceStatusCommand);

        match ($payload->action) {
            RecurringInvoiceAction::Pause  => $payload->recurringInvoice->pause(),
            RecurringInvoiceAction::Resume => $payload->recurringInvoice->resume($this->clock->now()),
            RecurringInvoiceAction::End    => $payload->recurringInvoice->end(),
        };

        return $payload;
    }
}
