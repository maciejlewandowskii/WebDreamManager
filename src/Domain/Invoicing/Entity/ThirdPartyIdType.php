<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;

enum ThirdPartyIdType: string
{
    use EnumValues;

    case Nip      = 'nip';
    case Internal = 'internal';
    case EuVat    = 'eu_vat';
    case Foreign  = 'foreign';
    case None     = 'none';

    public function isPolish(): bool
    {
        return $this === self::Nip || $this === self::Internal;
    }

    public function labelKey(): string
    {
        return 'invoice.third_party_id_type.' . $this->value;
    }
}
