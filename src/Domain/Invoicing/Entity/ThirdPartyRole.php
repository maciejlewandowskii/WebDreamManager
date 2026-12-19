<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;

enum ThirdPartyRole: string
{
    use EnumValues;

    case Factor                   = 'factor';
    case Recipient                = 'recipient';
    case OriginalEntity           = 'original_entity';
    case AdditionalBuyer          = 'additional_buyer';
    case Issuer                   = 'issuer';
    case Payer                    = 'payer';
    case LocalGovernmentIssuer    = 'jst_issuer';
    case LocalGovernmentRecipient = 'jst_recipient';
    case VatGroupIssuer           = 'gv_issuer';
    case VatGroupRecipient        = 'gv_recipient';
    case Employee                 = 'employee';

    public function ksefCode(): string
    {
        return match ($this) {
            self::Factor                   => '1',
            self::Recipient                => '2',
            self::OriginalEntity           => '3',
            self::AdditionalBuyer          => '4',
            self::Issuer                   => '5',
            self::Payer                    => '6',
            self::LocalGovernmentIssuer    => '7',
            self::LocalGovernmentRecipient => '8',
            self::VatGroupIssuer           => '9',
            self::VatGroupRecipient        => '10',
            self::Employee                 => '11',
        };
    }

    public function requiresPolishIdentifier(): bool
    {
        return $this === self::LocalGovernmentRecipient || $this === self::VatGroupRecipient;
    }

    public function labelKey(): string
    {
        return 'invoice.third_party_role.' . $this->value;
    }
}
