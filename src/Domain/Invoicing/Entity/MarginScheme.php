<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\EnumValues;
enum MarginScheme: string
{
    use EnumValues;

    case Tourism      = 'tourism';
    case UsedGoods    = 'used_goods';
    case WorksOfArt   = 'works_of_art';
    case Antiques     = 'antiques';

    public function labelKey(): string
    {
        return 'invoice.margin_scheme.' . $this->value;
    }

    public function ksefField(): string
    {
        return match ($this) {
            self::Tourism    => 'P_PMarzy_2',
            self::UsedGoods  => 'P_PMarzy_3_1',
            self::WorksOfArt => 'P_PMarzy_3_2',
            self::Antiques   => 'P_PMarzy_3_3',
        };
    }
}
