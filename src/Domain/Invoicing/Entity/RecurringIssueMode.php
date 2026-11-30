<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

enum RecurringIssueMode: string
{
    case Draft = 'draft';
    case Issue = 'issue';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function translationKey(): string
    {
        return 'recurring_invoice.issue_mode.' . $this->value;
    }
}
