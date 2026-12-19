<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

enum SettlementStatus: string
{
    case Unpaid  = 'unpaid';
    case Partial = 'partial';
    case Paid    = 'paid';

    public function labelKey(): string
    {
        return 'invoice.settlement.' . $this->value;
    }

    public function color(): string
    {
        return match ($this) {
            self::Unpaid  => 'secondary',
            self::Partial => 'warning',
            self::Paid    => 'success',
        };
    }
}
