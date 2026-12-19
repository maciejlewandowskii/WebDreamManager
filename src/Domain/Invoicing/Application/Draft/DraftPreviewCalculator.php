<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Draft;

use App\Domain\Invoicing\ValueObject\Decimal;
use App\Domain\Invoicing\ValueObject\LineAmounts;
use App\Domain\Invoicing\ValueObject\Money;
use App\Domain\Invoicing\ValueObject\PolishVatRules;
use App\Domain\Invoicing\ValueObject\PriceMethod;
use App\Domain\Invoicing\ValueObject\TaxableLine;
use App\Domain\Invoicing\ValueObject\VatBreakdown;
use App\Domain\Invoicing\ValueObject\VatRate;

final class DraftPreviewCalculator
{
    /** @param array<int, array<string, mixed>> $rows */
    public function breakdown(array $rows, string $priceMethod, string $currency, string $defaultRate): VatBreakdown
    {
        $lines = [];
        foreach ($rows as $row) {
            $line = $this->taxableLine($row, $defaultRate);
            if ($line !== null) {
                $lines[] = $line;
            }
        }

        return VatBreakdown::calculate($lines, $this->method($priceMethod), $this->currency($currency));
    }

    /** @param array<string, mixed> $row */
    public function lineAmounts(array $row, string $priceMethod, string $currency, string $defaultRate): ?LineAmounts
    {
        return $this->taxableLine($row, $defaultRate)?->amounts($this->method($priceMethod), $this->currency($currency));
    }

    /** @param array<string, mixed> $row */
    private function taxableLine(array $row, string $defaultRate): ?TaxableLine
    {
        $quantity = $this->value($row, 'quantity', '0');
        $price    = $this->value($row, 'unitPrice', '0');
        $discount = $this->value($row, 'discountPercent', '0');
        $rate     = $this->value($row, 'taxRate', $defaultRate);

        if (!Decimal::isValid($quantity) || !Decimal::isValid($price) || !Decimal::isValid($discount) || !VatRate::isSupported($rate)) {
            return null;
        }

        return new TaxableLine($quantity, $price, $discount, VatRate::fromInput($rate));
    }

    /** @param array<string, mixed> $row */
    private function value(array $row, string $key, string $default): string
    {
        $value = $row[$key] ?? $default;
        $value = is_scalar($value) ? str_replace(',', '.', trim((string) $value)) : $default;

        return $value !== '' ? $value : $default;
    }

    private function method(string $priceMethod): PriceMethod
    {
        return PriceMethod::tryFrom($priceMethod) ?? PriceMethod::Net;
    }

    private function currency(string $currency): string
    {
        return Money::supports(strtoupper($currency)) ? strtoupper($currency) : PolishVatRules::CURRENCY;
    }
}
