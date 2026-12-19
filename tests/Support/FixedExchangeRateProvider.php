<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Invoicing\Port\ExchangeRateProviderInterface;
use App\Domain\Invoicing\ValueObject\ExchangeRate;
use DateTimeImmutable;

final class FixedExchangeRateProvider implements ExchangeRateProviderInterface
{
    public function rateBefore(string $currency, DateTimeImmutable $date): ExchangeRate
    {
        return new ExchangeRate($currency, '4.2359', '109/A/NBP/2026', $date->modify('-1 day'));
    }
}
