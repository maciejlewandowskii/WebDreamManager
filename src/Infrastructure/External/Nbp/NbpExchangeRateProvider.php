<?php

declare(strict_types=1);

namespace App\Infrastructure\External\Nbp;

use App\Domain\Invoicing\Port\ExchangeRateProviderInterface;
use App\Domain\Invoicing\Port\ExchangeRateUnavailable;
use App\Domain\Invoicing\ValueObject\ExchangeRate;
use DateTimeImmutable;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

final readonly class NbpExchangeRateProvider implements ExchangeRateProviderInterface
{
    private const string ENDPOINT    = 'exchangerates/rates/a/%s/%s/%s/?format=json';
    private const int LOOKBACK_DAYS  = 14;

    public function __construct(
        private HttpClientInterface $nbpClient,
        private CacheInterface $cache,
    ) {
    }

    public function rateBefore(string $currency, DateTimeImmutable $date): ExchangeRate
    {
        $currency = strtoupper($currency);
        $end      = $date->setTime(0, 0)->modify('-1 day');
        $start    = $end->modify(sprintf('-%d days', self::LOOKBACK_DAYS));

        try {
            /** @var array{rate: string, table: string, date: string} $row */
            $row = $this->cache->get(
                sprintf('nbp_rate_%s_%s', $currency, $end->format('Ymd')),
                function (ItemInterface $item) use ($currency, $start, $end): array {
                    $item->expiresAfter(86400 * 30);

                    return $this->fetchLastRate($currency, $start, $end);
                },
            );
        } catch (ExchangeRateUnavailable $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw ExchangeRateUnavailable::for($currency, $date, $exception);
        }

        return new ExchangeRate($currency, $row['rate'], $row['table'], new DateTimeImmutable($row['date']));
    }

    /** @return array{rate: string, table: string, date: string} */
    private function fetchLastRate(string $currency, DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $response = $this->nbpClient->request('GET', sprintf(self::ENDPOINT, strtolower($currency), $start->format('Y-m-d'), $end->format('Y-m-d')));

        if ($response->getStatusCode() !== 200) {
            throw ExchangeRateUnavailable::for($currency, $end->modify('+1 day'));
        }

        $payload = $response->toArray();
        $rates   = $payload['rates'] ?? null;
        if (!is_array($rates) || $rates === []) {
            throw ExchangeRateUnavailable::for($currency, $end->modify('+1 day'));
        }

        $last = end($rates);
        if (!is_array($last) || !isset($last['mid'], $last['no'], $last['effectiveDate']) || !is_numeric($last['mid']) || !is_string($last['no']) || !is_string($last['effectiveDate'])) {
            throw ExchangeRateUnavailable::for($currency, $end->modify('+1 day'));
        }

        return [
            'rate'  => number_format((float) $last['mid'], 6, '.', ''),
            'table' => $last['no'],
            'date'  => $last['effectiveDate'],
        ];
    }
}
