<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Port;

use App\Domain\Invoicing\ValueObject\ExchangeRate;
use DateTimeImmutable;

interface ExchangeRateProviderInterface
{
    /**
     * Average rate from the last business day strictly before the given date (art. 31a of the VAT Act).
     *
     * @throws ExchangeRateUnavailable
     */
    public function rateBefore(string $currency, DateTimeImmutable $date): ExchangeRate;
}
