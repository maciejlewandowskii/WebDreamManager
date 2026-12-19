<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;
use DateTimeImmutable;

enum NumberingReset: string
{
    use EnumValues;

    case Never   = 'never';
    case Yearly  = 'yearly';
    case Monthly = 'monthly';

    public function labelKey(): string
    {
        return 'invoice.numbering_reset.' . $this->value;
    }

    public function periodKey(DateTimeImmutable $date): string
    {
        return match ($this) {
            self::Never   => 'all',
            self::Yearly  => $date->format('Y'),
            self::Monthly => $date->format('Y-m'),
        };
    }
}
