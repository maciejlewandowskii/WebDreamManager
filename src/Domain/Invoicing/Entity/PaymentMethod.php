<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;
enum PaymentMethod: string
{
    use EnumValues;

    case Transfer = 'transfer';
    case Cash     = 'cash';
    case Card     = 'card';
    case Mobile   = 'mobile';
    case Voucher  = 'voucher';
    case Cheque   = 'cheque';
    case Credit   = 'credit';

    public function labelKey(): string
    {
        return 'invoice.payment_method.' . $this->value;
    }

    public function ksefCode(): int
    {
        return match ($this) {
            self::Cash     => 1,
            self::Card     => 2,
            self::Voucher  => 3,
            self::Cheque   => 4,
            self::Credit   => 5,
            self::Transfer => 6,
            self::Mobile   => 7,
        };
    }
}
