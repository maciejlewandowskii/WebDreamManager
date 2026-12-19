<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\DeleteInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\DeleteInvoice\DeleteInvoiceCommand;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.delete', attributes: ['priority' => 200])]
final readonly class AssertDraftInvoiceStage implements PipelineHandlerInterface
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof DeleteInvoiceCommand);

        if (!$payload->invoice->isDeletable()) {
            throw InvoiceRuleViolation::single('invoice.error.delete_issued');
        }

        return $payload;
    }
}
