<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\IssueInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\IssueInvoice\IssueInvoiceCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.issue', attributes: ['priority' => -200])]
final readonly class LogIssueInvoiceStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof IssueInvoiceCommand);

        $invoice = $payload->invoice;
        $this->logUserAction(
            "Invoice issued: #{$invoice->getDisplayNumber()}",
            'invoices',
            ['id' => $invoice->getId(), 'number' => $invoice->getNumber(), 'kind' => $invoice->getKind()->value, 'gross' => $invoice->getGrossTotal(), 'currency' => $invoice->getCurrency()],
        );

        return $payload;
    }
}
