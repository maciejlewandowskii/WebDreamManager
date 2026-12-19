<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CancelInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\CancelInvoice\CancelInvoiceCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.cancel', attributes: ['priority' => -200])]
final readonly class LogCancelInvoiceStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof CancelInvoiceCommand);

        $this->logUserAction(
            "Invoice cancelled: #{$payload->invoice->getDisplayNumber()}",
            'invoices',
            ['id' => $payload->invoice->getId(), 'number' => $payload->invoice->getNumber()],
        );

        return $payload;
    }
}
