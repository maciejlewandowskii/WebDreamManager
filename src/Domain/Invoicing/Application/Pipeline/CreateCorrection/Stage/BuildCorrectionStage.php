<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CreateCorrection\Stage;

use App\Domain\Invoicing\Application\Pipeline\CreateCorrection\CreateCorrectionCommand;
use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Repository\InvoiceRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.create_correction', attributes: ['priority' => 200])]
final readonly class BuildCorrectionStage implements PipelineHandlerInterface
{
    public function __construct(private InvoiceRepositoryInterface $invoices)
    {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof CreateCorrectionCommand);

        $original    = $payload->original;
        $corrections = $this->invoices->findCorrectionsOf($original);

        if (array_any($corrections, static fn (Invoice $correction): bool => $correction->isDraft())) {
            throw InvoiceRuleViolation::single('invoice.error.correction_draft_exists');
        }

        $payload->result = Invoice::correctionOf($original, new DateTimeImmutable('today'));

        return $payload;
    }
}
