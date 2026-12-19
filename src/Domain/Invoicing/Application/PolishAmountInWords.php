<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application;

use App\Domain\Invoicing\ValueObject\Money;
use App\Domain\Invoicing\ValueObject\PolishVatRules;
use MessageFormatter;
use NumberFormatter;

final class PolishAmountInWords
{
    private const string LOCALE = 'pl';
    private const string ZLOTY  = '{0, plural, one{złoty} few{złote} other{złotych}}';

    public function format(Money $money): string
    {
        [$whole, $fraction] = explode('.', ltrim($money->toDecimal(), '-'));

        $words    = new NumberFormatter(self::LOCALE, NumberFormatter::SPELLOUT)->format((int) $whole);
        $currency = $money->currency === PolishVatRules::CURRENCY
            ? new MessageFormatter(self::LOCALE, self::ZLOTY)->format([(int) $whole])
            : $money->currency;

        return sprintf('%s%s %s %s/100', $money->isNegative() ? 'minus ' : '', $words, $currency, $fraction);
    }
}
