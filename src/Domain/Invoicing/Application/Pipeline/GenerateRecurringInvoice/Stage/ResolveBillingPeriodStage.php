<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\GenerateRecurringInvoiceCommand;
use App\Domain\Invoicing\Repository\RecurringInvoiceRunRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.generate', attributes: ['priority' => 300])]
final readonly class ResolveBillingPeriodStage implements PipelineHandlerInterface
{
    public function __construct(private RecurringInvoiceRunRepositoryInterface $runRepository) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof GenerateRecurringInvoiceCommand);

        $payload->period        = $payload->recurringInvoice->billingPeriodFor($payload->occurrence);
        $payload->alreadyBilled = $this->runRepository->existsFor($payload->recurringInvoice, $payload->occurrence);

        return $payload;
    }
}
