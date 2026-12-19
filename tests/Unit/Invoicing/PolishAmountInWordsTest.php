<?php

declare(strict_types=1);

namespace App\Tests\Unit\Invoicing;

use App\Domain\Invoicing\Application\PolishAmountInWords;
use App\Domain\Invoicing\ValueObject\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PolishAmountInWordsTest extends TestCase
{
    #[DataProvider('amounts')]
    public function testAmountIsSpelledInPolish(string $amount, string $currency, string $expected): void
    {
        self::assertSame($expected, new PolishAmountInWords()->format(Money::fromDecimal($amount, $currency)));
    }

    /** @return iterable<array{string, string, string}> */
    public static function amounts(): iterable
    {
        yield ['0.05', 'PLN', 'zero złotych 05/100'];
        yield ['1', 'PLN', 'jeden złoty 00/100'];
        yield ['22.50', 'PLN', 'dwadzieścia dwa złote 50/100'];
        yield ['112', 'PLN', 'sto dwanaście złotych 00/100'];
        yield ['1341.76', 'PLN', 'tysiąc trzysta czterdzieści jeden złotych 76/100'];
        yield ['-5', 'EUR', 'minus pięć EUR 00/100'];
    }
}
