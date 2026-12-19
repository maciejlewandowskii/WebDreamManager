<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\GenerateRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\IssueInvoice\IssueInvoiceCommand;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Entity\RecurringIssueMode;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

#[AutoconfigureTag('app.recurring_invoice.generate', attributes: ['priority' => 150])]
final readonly class IssueGeneratedInvoiceStage implements PipelineHandlerInterface
{
    /** @param iterable<PipelineHandlerInterface> $issueHandlers */
    public function __construct(
        #[AutowireIterator('app.invoice.issue')] private iterable $issueHandlers,
    ) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof GenerateRecurringInvoiceCommand);

        if ($payload->invoice === null || $payload->recurringInvoice->getIssueMode() !== RecurringIssueMode::Issue) {
            return $payload;
        }

        try {
            new PipelineProcessor($this->issueHandlers)->run(new IssueInvoiceCommand($payload->invoice));
        } catch (InvoiceRuleViolation $violation) {
            $payload->issueViolations = $violation->keys();
        }

        return $payload;
    }
}
