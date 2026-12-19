<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;
enum CorrectionEffect: string
{
    use EnumValues;

    case OriginalPeriod   = 'original_period';
    case CorrectionPeriod = 'correction_period';
    case Other            = 'other';

    public function labelKey(): string
    {
        return 'invoice.correction_effect.' . $this->value;
    }

    public function ksefCode(): int
    {
        return match ($this) {
            self::OriginalPeriod   => 1,
            self::CorrectionPeriod => 2,
            self::Other            => 3,
        };
    }
}
