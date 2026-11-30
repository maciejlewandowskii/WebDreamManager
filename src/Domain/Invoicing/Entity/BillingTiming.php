<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

enum BillingTiming: string
{
    case InAdvance = 'in_advance';
    case InArrears = 'in_arrears';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function translationKey(): string
    {
        return 'recurring_invoice.billing_timing.' . $this->value;
    }
}
