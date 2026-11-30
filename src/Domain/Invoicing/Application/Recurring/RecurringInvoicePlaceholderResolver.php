<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Recurring;

use App\Domain\Invoicing\ValueObject\BillingPeriod;
use DateTimeImmutable;
use IntlDateFormatter;

final class RecurringInvoicePlaceholderResolver
{
    public const array PLACEHOLDERS = [
        '{month}',
        '{month_number}',
        '{year}',
        '{quarter}',
        '{week}',
        '{period_start}',
        '{period_end}',
        '{issue_date}',
    ];

    public function resolve(string $text, BillingPeriod $period, DateTimeImmutable $issueDate, string $locale): string
    {
        if (!str_contains($text, '{')) {
            return $text;
        }

        $start = $period->start;

        return strtr($text, [
            '{month}'        => $this->monthName($start, $locale),
            '{month_number}' => $start->format('m'),
            '{year}'         => $start->format('Y'),
            '{quarter}'      => (string) (intdiv((int) $start->format('n') - 1, 3) + 1),
            '{week}'         => $start->format('W'),
            '{period_start}' => $start->format('d.m.Y'),
            '{period_end}'   => $period->end->format('d.m.Y'),
            '{issue_date}'   => $issueDate->format('d.m.Y'),
        ]);
    }

    private function monthName(DateTimeImmutable $date, string $locale): string
    {
        $formatter = new IntlDateFormatter($locale, IntlDateFormatter::NONE, IntlDateFormatter::NONE, $date->getTimezone(), null, 'LLLL');
        $name      = $formatter->format($date);

        return $name === false ? $date->format('F') : mb_ucfirst($name);
    }
}
