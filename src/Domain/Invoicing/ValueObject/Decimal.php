<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use Brick\Math\BigDecimal;
use InvalidArgumentException;

final class Decimal
{
    public static function isValid(string $value): bool
    {
        return preg_match('/^-?\d+([.,]\d+)?$/', trim($value)) === 1;
    }

    public static function of(string $value): BigDecimal
    {
        if (!self::isValid($value)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid decimal number.', $value));
        }

        return BigDecimal::of(str_replace(',', '.', trim($value)));
    }
}
