<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;
enum BuyerIdType: string
{
    use EnumValues;

    case Nip     = 'nip';
    case EuVat   = 'eu_vat';
    case Foreign = 'foreign';
    case None    = 'none';

    public function labelKey(): string
    {
        return 'invoice.buyer_id_type.' . $this->value;
    }
}
