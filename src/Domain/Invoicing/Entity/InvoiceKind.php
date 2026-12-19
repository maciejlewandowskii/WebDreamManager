<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;

enum InvoiceKind: string
{
    use EnumValues;

    case Vat        = 'vat';
    case Proforma   = 'proforma';
    case Advance    = 'advance';
    case Final      = 'final';
    case Correction = 'correction';

    public function labelKey(): string
    {
        return 'invoice.kind.' . $this->value;
    }

    public function isFiscal(): bool
    {
        return $this !== self::Proforma;
    }

    public function isCorrectable(): bool
    {
        return in_array($this, [self::Vat, self::Advance, self::Final], true);
    }

    public function ksefCode(?self $correctedKind = null): ?string
    {
        return match ($this) {
            self::Vat        => 'VAT',
            self::Advance    => 'ZAL',
            self::Final      => 'ROZ',
            self::Correction => match ($correctedKind) {
                self::Advance => 'KOR_ZAL',
                self::Final   => 'KOR_ROZ',
                default       => 'KOR',
            },
            self::Proforma   => null,
        };
    }

    /** @return list<self> */
    public static function creatable(): array
    {
        return [self::Vat, self::Proforma, self::Advance, self::Final];
    }
}
