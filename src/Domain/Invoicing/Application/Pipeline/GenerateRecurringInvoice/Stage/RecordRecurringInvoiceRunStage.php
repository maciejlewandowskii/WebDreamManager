<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\GenerateRecurringInvoiceCommand;
use App\Domain\Invoicing\Entity\RecurringInvoiceRun;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.recurring_invoice.generate', attributes: ['priority' => 100])]
final readonly class RecordRecurringInvoiceRunStage implements PipelineHandlerInterface
{
    public function __construct(private EntityManagerInterface $em) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof GenerateRecurringInvoiceCommand);
        assert($payload->period !== null);

        $recurringInvoice = $payload->recurringInvoice;

        if ($payload->invoice === null) {
            $recurringInvoice->skipOccurrence($payload->occurrence);
        } else {
            $payload->run = new RecurringInvoiceRun($recurringInvoice, $payload->invoice, $payload->occurrence, $payload->period, $payload->issueViolations);
            $this->em->persist($payload->run);
            $recurringInvoice->recordOccurrence($payload->occurrence);
        }

        $this->em->flush();

        return $payload;
    }
}
