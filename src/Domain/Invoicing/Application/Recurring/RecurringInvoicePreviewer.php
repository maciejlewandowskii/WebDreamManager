<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Recurring;

use App\Domain\Invoicing\Entity\BillingTiming;
use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\ValueObject\BillingPeriod;
use App\Domain\Invoicing\ValueObject\RecurrenceSchedule;
use DateTimeImmutable;

final readonly class RecurringInvoicePreviewer
{
    public function __construct(
        private RecurringInvoiceDraftFactory $draftFactory,
        private RecurringInvoicePlaceholderResolver $placeholders,
    ) {}

    /** @return list<array{date: DateTimeImmutable, period: BillingPeriod}> */
    public function upcoming(RecurringInvoice $recurringInvoice, int $limit): array
    {
        return $this->withPeriods(
            $recurringInvoice->schedule(),
            $recurringInvoice->getBillingTiming(),
            $recurringInvoice->upcomingOccurrences($limit),
        );
    }

    /** @return list<array{date: DateTimeImmutable, period: BillingPeriod}> */
    public function plan(
        RecurrenceSchedule $schedule,
        BillingTiming $timing,
        DateTimeImmutable $today,
        int $occurrencesCount,
        ?DateTimeImmutable $lastOccurrence,
        int $limit,
    ): array {
        $first = $schedule->firstDue($today, $occurrencesCount, $lastOccurrence);

        return $this->withPeriods($schedule, $timing, $schedule->upcoming($first, $occurrencesCount, $limit));
    }

    /** @return list<array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string}> */
    public function items(RecurringInvoice $recurringInvoice, BillingPeriod $period, DateTimeImmutable $issueDate): array
    {
        return $this->draftFactory->items($recurringInvoice, $period, $issueDate);
    }

    public function resolve(string $text, BillingPeriod $period, DateTimeImmutable $issueDate, string $locale): string
    {
        return $this->placeholders->resolve($text, $period, $issueDate, $locale);
    }

    /**
     * @param list<DateTimeImmutable> $dates
     * @return list<array{date: DateTimeImmutable, period: BillingPeriod}>
     */
    private function withPeriods(RecurrenceSchedule $schedule, BillingTiming $timing, array $dates): array
    {
        $runs = [];
        foreach ($dates as $date) {
            $runs[] = ['date' => $date, 'period' => $schedule->billingPeriod($date, $timing)];
        }

        return $runs;
    }
}
