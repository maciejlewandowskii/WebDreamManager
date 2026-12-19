<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use Brick\Math\RoundingMode;

final readonly class TaxableLine
{
    private const int QUANTITY_SCALE = 4;

    public function __construct(
        public string $quantity,
        public string $unitPrice,
        public string $discountPercent,
        public VatRate $vatRate,
    ) {
    }

    public function amounts(PriceMethod $method, string $currency): LineAmounts
    {
        $quantity = Decimal::of($this->quantity)->toScale(self::QUANTITY_SCALE, RoundingMode::HalfUp);
        $base     = Money::fromDecimal($this->unitPrice, $currency)->multiply($quantity);
        $discount = $base->multiply(Decimal::of($this->discountPercent)->toBigRational()->dividedBy(100));
        $value    = $base->subtract($discount);
        $summary  = $method === PriceMethod::Gross
            ? VatSummaryLine::fromGross($this->vatRate, $value)
            : VatSummaryLine::fromNet($this->vatRate, $value);

        return new LineAmounts($value, $discount, $summary->net, $summary->vat, $summary->gross);
    }
}
