<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

enum RecurrenceFrequency: string
{
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';

    public function months(): int
    {
        return match ($this) {
            self::Weekly    => 0,
            self::Monthly   => 1,
            self::Quarterly => 3,
            self::Yearly    => 12,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function translationKey(): string
    {
        return 'recurring_invoice.frequency.' . $this->value;
    }
}
