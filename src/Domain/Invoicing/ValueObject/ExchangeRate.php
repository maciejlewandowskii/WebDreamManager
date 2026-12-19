<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use Brick\Math\RoundingMode;
use DateTimeImmutable;

final readonly class ExchangeRate
{
    private const int SCALE = 6;

    public string $rate;

    public function __construct(
        public string $currency,
        string $rate,
        public string $tableNumber,
        public DateTimeImmutable $effectiveDate,
    ) {
        $this->rate = (string) Decimal::of($rate)->toScale(self::SCALE, RoundingMode::HalfUp);
    }
}
