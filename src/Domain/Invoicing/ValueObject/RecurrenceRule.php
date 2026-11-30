<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use App\Domain\Invoicing\Entity\RecurrenceFrequency;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class RecurrenceRule
{
    public DateTimeImmutable $anchor;

    public function __construct(
        public RecurrenceFrequency $frequency,
        public int $interval,
        DateTimeImmutable $anchor,
        public ?int $dayOfMonth = null,
    ) {
        if ($interval < 1) {
            throw new InvalidArgumentException('Recurrence interval must be at least 1.');
        }
        if ($dayOfMonth !== null && ($dayOfMonth < 1 || $dayOfMonth > 31)) {
            throw new InvalidArgumentException('Day of month must be between 1 and 31.');
        }

        $this->anchor = $anchor->setTime(0, 0);
    }

    public function occurrence(int $index): DateTimeImmutable
    {
        if ($this->frequency === RecurrenceFrequency::Weekly) {
            return $this->anchor->modify(sprintf('%+d days', 7 * $this->interval * $index));
        }

        $month = $this->anchor
            ->modify('first day of this month')
            ->modify(sprintf('%+d months', $this->stepMonths() * $index));
        $day   = min($this->dayOfMonth ?? (int) $this->anchor->format('j'), (int) $month->format('t'));

        return $month->setDate((int) $month->format('Y'), (int) $month->format('n'), $day);
    }

    public function firstOnOrAfter(DateTimeImmutable $date): DateTimeImmutable
    {
        return $this->occurrence($this->firstIndexOnOrAfter($date->setTime(0, 0)));
    }

    public function after(DateTimeImmutable $occurrence): DateTimeImmutable
    {
        return $this->firstOnOrAfter($occurrence->modify('+1 day'));
    }

    public function before(DateTimeImmutable $occurrence): DateTimeImmutable
    {
        return $this->occurrence($this->firstIndexOnOrAfter($occurrence->setTime(0, 0)) - 1);
    }

    private function firstIndexOnOrAfter(DateTimeImmutable $date): int
    {
        $index = $this->estimateIndex($date) - 1;
        while ($this->occurrence($index) < $date) {
            $index++;
        }

        return $index;
    }

    private function estimateIndex(DateTimeImmutable $date): int
    {
        if ($this->frequency === RecurrenceFrequency::Weekly) {
            $diff = $this->anchor->diff($date);
            $days = (int) $diff->days * ($diff->invert === 1 ? -1 : 1);

            return intdiv($days, 7 * $this->interval);
        }

        $months = ((int) $date->format('Y') - (int) $this->anchor->format('Y')) * 12
            + (int) $date->format('n') - (int) $this->anchor->format('n');

        return intdiv($months, $this->stepMonths());
    }

    public function stepMonths(): int
    {
        return $this->frequency->months() * $this->interval;
    }
}
