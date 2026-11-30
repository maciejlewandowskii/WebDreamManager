<?php

declare(strict_types=1);

namespace App\Infrastructure\Scheduler;

use App\Domain\Invoicing\Repository\RecurringInvoiceRepositoryInterface;
use App\Infrastructure\Messenger\RecurringInvoice\GenerateRecurringInvoiceMessage;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final class GenerateDueRecurringInvoicesHandler
{
    public function __construct(
        private readonly RecurringInvoiceRepositoryInterface $repository,
        private readonly ClockInterface $clock,
        private readonly MessageBusInterface $bus,
    ) {}

    public function __invoke(GenerateDueRecurringInvoicesMessage $message): void
    {
        foreach ($this->repository->findDueIds($this->clock->now()->setTime(0, 0)) as $id) {
            $this->bus->dispatch(new GenerateRecurringInvoiceMessage($id));
        }
    }
}
