<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Recurring;

use App\Domain\Invoicing\Application\Pipeline\GenerateRecurringInvoice\GenerateRecurringInvoiceCommand;
use App\Domain\Invoicing\Repository\RecurringInvoiceRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class RecurringInvoiceGenerator
{
    public const int MAX_OCCURRENCES_PER_RUN = 12;

    /** @param iterable<PipelineHandlerInterface> $generateHandlers */
    public function __construct(
        private EntityManagerInterface $em,
        private RecurringInvoiceRepositoryInterface $repository,
        private ClockInterface $clock,
        #[AutowireIterator('app.recurring_invoice.generate')] private iterable $generateHandlers,
    ) {}

    public function generateDue(string $recurringInvoiceId): int
    {
        $today     = $this->clock->now()->setTime(0, 0);
        $generated = 0;

        for ($i = 0; $i < self::MAX_OCCURRENCES_PER_RUN; $i++) {
            $processed = $this->em->wrapInTransaction(function () use ($recurringInvoiceId, $today): ?GenerateRecurringInvoiceCommand {
                $recurringInvoice = $this->repository->findForUpdate($recurringInvoiceId);
                $occurrence       = $recurringInvoice?->getNextRunDate();
                if ($recurringInvoice === null || $occurrence === null || !$recurringInvoice->isDueOn($today)) {
                    return null;
                }

                $command = new GenerateRecurringInvoiceCommand($recurringInvoice, $occurrence, $today);
                new PipelineProcessor($this->generateHandlers)->run($command);

                return $command;
            });

            if (!$processed instanceof GenerateRecurringInvoiceCommand) {
                break;
            }

            if ($processed->run !== null) {
                $generated++;
            }
        }

        return $generated;
    }
}
