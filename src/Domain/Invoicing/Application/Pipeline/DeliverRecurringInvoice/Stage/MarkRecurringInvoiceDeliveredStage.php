<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\DeliverRecurringInvoice\DeliverRecurringInvoiceCommand;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.deliver', attributes: ['priority' => 100])]
final readonly class MarkRecurringInvoiceDeliveredStage implements PipelineHandlerInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof DeliverRecurringInvoiceCommand);

        if ($payload->skipReason !== null) {
            $payload->run->markDeliveryFailed($payload->skipReason);
        } else {
            $payload->run->markDelivered($this->clock->now());
        }

        $this->em->flush();

        return $payload;
    }
}
