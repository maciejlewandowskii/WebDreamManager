<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\RegisterInvoicePayment\Stage;

use App\Domain\Invoicing\Application\Pipeline\RegisterInvoicePayment\RegisterInvoicePaymentCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.register_payment', attributes: ['priority' => -200])]
final readonly class LogRegisterPaymentStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof RegisterInvoicePaymentCommand);

        $this->logUserAction(
            "Payment registered for invoice #{$payload->invoice->getDisplayNumber()}",
            'invoices',
            ['id' => $payload->invoice->getId(), 'amount' => $payload->amount, 'currency' => $payload->invoice->getCurrency(), 'paid_at' => $payload->paidAt->format('Y-m-d')],
        );

        return $payload;
    }
}
