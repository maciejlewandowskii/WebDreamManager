<?php

declare(strict_types=1);

namespace App\Infrastructure\Messenger\RecurringInvoice;

use App\Domain\Invoicing\Port\RecurringInvoiceDeliveryQueueInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class MessengerRecurringInvoiceDeliveryQueue implements RecurringInvoiceDeliveryQueueInterface
{
    public function __construct(private MessageBusInterface $bus) {}

    public function queue(string $runId): void
    {
        $this->bus->dispatch(new DeliverRecurringInvoiceMessage($runId));
    }
}
