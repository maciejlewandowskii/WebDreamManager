<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

enum PriceMethod: string
{
    use EnumValues;

    case Net   = 'net';
    case Gross = 'gross';

    public function labelKey(): string
    {
        return 'invoice.price_method.' . $this->value;
    }
}
