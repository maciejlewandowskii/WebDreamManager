<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Port;

use DateTimeImmutable;
use RuntimeException;
use Throwable;

final class ExchangeRateUnavailable extends RuntimeException
{
    public static function for(string $currency, DateTimeImmutable $date, ?Throwable $previous = null): self
    {
        return new self(sprintf('No NBP rate for %s before %s.', $currency, $date->format('Y-m-d')), 0, $previous);
    }
}
