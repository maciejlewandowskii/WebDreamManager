<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\GenerateRecurringInvoiceCommand;
use App\Domain\Notifications\Application\NotificationDispatcher;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.generate', attributes: ['priority' => -100])]
final readonly class DispatchRecurringInvoiceGeneratedNotificationStage implements PipelineHandlerInterface
{
    public function __construct(private NotificationDispatcher $dispatcher) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof GenerateRecurringInvoiceCommand);

        if ($payload->invoice === null || $payload->period === null) {
            return $payload;
        }

        $invoice          = $payload->invoice;
        $recurringInvoice = $payload->recurringInvoice;
        $customer         = $invoice->getCustomer();

        $this->dispatcher->dispatch(
            eventName: 'invoice.recurring_generated',
            emailSubject: sprintf('Recurring invoice %s generated for %s', $invoice->getDisplayNumber(), $customer->getName()),
            emailTemplate: 'notifications/recurring_invoice_generated.html.twig',
            smsText: sprintf('Recurring invoice %s for %s has been generated (%s).', $invoice->getDisplayNumber(), $customer->getName(), $invoice->getStatus()->label()),
            templateContext: [
                'invoice'              => $invoice,
                'customer'             => $customer,
                'recurringInvoiceId'   => $recurringInvoice->getId(),
                'recurringInvoiceName' => $recurringInvoice->getName(),
                'issueViolations'      => $payload->issueViolations,
                'periodStart'          => $payload->period->start->format('d.m.Y'),
                'periodEnd'            => $payload->period->end->format('d.m.Y'),
            ],
        );

        return $payload;
    }
}
