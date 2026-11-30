<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use App\Domain\Invoicing\Entity\BillingTiming;
use App\Domain\Invoicing\Entity\RecurrenceFrequency;
use DateTimeImmutable;

final readonly class RecurrenceSchedule
{
    public function __construct(
        public RecurrenceRule $rule,
        public ?DateTimeImmutable $endDate = null,
        public ?int $maxOccurrences = null,
    ) {}

    public function firstDue(DateTimeImmutable $today, int $occurrencesCount, ?DateTimeImmutable $lastOccurrence): ?DateTimeImmutable
    {
        $today = $today->setTime(0, 0);
        $from  = $today > $this->rule->anchor ? $today : $this->rule->anchor;
        if ($lastOccurrence !== null && $lastOccurrence >= $from) {
            $from = $lastOccurrence->modify('+1 day');
        }

        return $this->allowed($this->rule->firstOnOrAfter($from), $occurrencesCount);
    }

    public function following(DateTimeImmutable $occurrence, int $occurrencesCount): ?DateTimeImmutable
    {
        return $this->allowed($this->rule->after($occurrence), $occurrencesCount);
    }

    /** @return list<DateTimeImmutable> */
    public function upcoming(?DateTimeImmutable $first, int $occurrencesCount, int $limit): array
    {
        $dates = [];
        $next  = $first !== null ? $this->allowed($first, $occurrencesCount) : null;

        while ($next !== null && count($dates) < $limit) {
            $dates[] = $next;
            $next    = $this->following($next, $occurrencesCount + count($dates));
        }

        return $dates;
    }

    public function billingPeriod(DateTimeImmutable $occurrence, BillingTiming $timing): BillingPeriod
    {
        $occurrence = $occurrence->setTime(0, 0);

        if ($this->rule->frequency === RecurrenceFrequency::Weekly) {
            return $timing === BillingTiming::InArrears
                ? new BillingPeriod($this->rule->before($occurrence), $occurrence->modify('-1 day'))
                : new BillingPeriod($occurrence, $this->rule->after($occurrence)->modify('-1 day'));
        }

        $step       = $this->rule->stepMonths();
        $monthStart = $occurrence->modify('first day of this month');
        $start      = $timing === BillingTiming::InArrears ? $monthStart->modify(sprintf('-%d months', $step)) : $monthStart;

        return new BillingPeriod($start, $start->modify(sprintf('+%d months', $step))->modify('-1 day'));
    }

    private function allowed(DateTimeImmutable $date, int $occurrencesCount): ?DateTimeImmutable
    {
        if ($this->maxOccurrences !== null && $occurrencesCount >= $this->maxOccurrences) {
            return null;
        }
        if ($this->endDate !== null && $date > $this->endDate) {
            return null;
        }

        return $date;
    }
}
