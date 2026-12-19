<?php

declare(strict_types=1);

namespace App\Tests\Unit\Invoicing;

use App\Domain\Invoicing\Entity\TaxIdentifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TaxIdentifierTest extends TestCase
{
    public function testNip(): void
    {
        self::assertTrue(TaxIdentifier::isValidNip('PL 526-104-08-28'));
        self::assertFalse(TaxIdentifier::isValidNip('5261040829'));
        self::assertFalse(TaxIdentifier::isValidNip(''));
    }

    #[DataProvider('euVatNumbers')]
    public function testEuVat(string $number, ?string $country, bool $valid): void
    {
        self::assertSame($valid, TaxIdentifier::isValidEuVat($number, $country));
    }

    /** @return iterable<string, array{string, string|null, bool}> */
    public static function euVatNumbers(): iterable
    {
        yield 'prefixed'               => ['DE123456789', null, true];
        yield 'country given'          => ['123456789', 'DE', true];
        yield 'Greek VAT prefix'       => ['EL123456789', 'GR', true];
        yield 'Greek ISO country code' => ['123456789', 'GR', true];
        yield 'Northern Ireland'       => ['XI123456789', null, true];
        yield 'outside the EU'         => ['123456789', 'US', false];
    }
}
