<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\IssueInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\IssueInvoice\IssueInvoiceCommand;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.issue', attributes: ['priority' => 200])]
final readonly class ValidateIssuableStage implements PipelineHandlerInterface
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof IssueInvoiceCommand);

        $payload->invoice->assertDraft();
        $violations = $payload->invoice->issuabilityViolations();
        if ($violations !== []) {
            throw new InvoiceRuleViolation($violations);
        }

        return $payload;
    }
}
