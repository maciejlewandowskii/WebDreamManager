<?php

declare(strict_types=1);

namespace App\Tests\Unit\Invoicing;

use App\Domain\Invoicing\ValueObject\ExchangeRate;
use App\Domain\Invoicing\ValueObject\Money;
use App\Domain\Invoicing\ValueObject\PriceMethod;
use App\Domain\Invoicing\ValueObject\TaxableLine;
use App\Domain\Invoicing\ValueObject\VatBreakdown;
use App\Domain\Invoicing\ValueObject\VatRate;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    #[DataProvider('roundedAmounts')]
    public function testAmountsAreRoundedHalfAwayFromZero(string $input, string $expected): void
    {
        self::assertSame($expected, Money::fromDecimal($input, 'PLN')->toDecimal());
    }

    /** @return iterable<array{string, string}> */
    public static function roundedAmounts(): iterable
    {
        yield ['0.005', '0.01'];
        yield ['-0.005', '-0.01'];
        yield ['1,994', '1.99'];
        yield ['999999999999.99', '999999999999.99'];
    }

    public function testConversionToPln(): void
    {
        $rate = new ExchangeRate('EUR', '4.2359', '109/A/NBP/2026', new DateTimeImmutable('2026-06-09'));

        self::assertSame('97.43', Money::fromDecimal('23.00', 'EUR')->convert($rate)->toDecimal());
    }

    public function testDifferentCurrenciesCannotBeAdded(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::zero('PLN')->add(Money::zero('EUR'));
    }

    public function testVatIsCalculatedPerRateFromNetAndGross(): void
    {
        $lines = [new TaxableLine('3', '33.33', '10', VatRate::Rate23), new TaxableLine('0.3333', '99.99', '0', VatRate::Rate23)];

        $net = VatBreakdown::calculate($lines, PriceMethod::Net, 'PLN');
        self::assertSame(['123.32', '28.36', '151.68'], [$net->netTotal()->toDecimal(), $net->vatTotal()->toDecimal(), $net->grossTotal()->toDecimal()]);

        $gross = VatBreakdown::calculate($lines, PriceMethod::Gross, 'PLN');
        self::assertSame(['100.26', '23.06', '123.32'], [$gross->netTotal()->toDecimal(), $gross->vatTotal()->toDecimal(), $gross->grossTotal()->toDecimal()]);
    }

    public function testAllocationKeepsTheExactTotal(): void
    {
        $order = VatBreakdown::calculate([
            new TaxableLine('1', '100', '0', VatRate::Rate23),
            new TaxableLine('1', '100', '0', VatRate::Rate8),
            new TaxableLine('1', '100', '0', VatRate::Rate5),
        ], PriceMethod::Net, 'PLN');

        self::assertSame('100.00', $order->allocate(Money::fromDecimal('100', 'PLN'))->grossTotal()->toDecimal());
    }
}
