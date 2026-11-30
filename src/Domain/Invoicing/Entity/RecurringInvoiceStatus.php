<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

enum RecurringInvoiceStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Ended = 'ended';

    public function translationKey(): string
    {
        return 'recurring_invoice.status.' . $this->value;
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Paused => 'warning',
            self::Ended  => 'outline',
        };
    }
}
