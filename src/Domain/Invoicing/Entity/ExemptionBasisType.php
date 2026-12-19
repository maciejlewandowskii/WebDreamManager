<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;
enum ExemptionBasisType: string
{
    use EnumValues;

    case Act       = 'act';
    case Directive = 'directive';
    case Other     = 'other';

    public function labelKey(): string
    {
        return 'invoice.exemption_basis_type.' . $this->value;
    }

    public function ksefField(): string
    {
        return match ($this) {
            self::Act       => 'P_19A',
            self::Directive => 'P_19B',
            self::Other     => 'P_19C',
        };
    }
}
