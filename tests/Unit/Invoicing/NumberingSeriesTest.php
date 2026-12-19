<?php

declare(strict_types=1);

namespace App\Tests\Unit\Invoicing;

use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Entity\NumberingReset;
use App\Domain\Invoicing\Entity\NumberingSeries;
use DateTime;
use PHPUnit\Framework\TestCase;

final class NumberingSeriesTest extends TestCase
{
    public function testPatternWithoutCounterIsRejectedOnThePatternField(): void
    {
        try {
            new NumberingSeries('Sprzedaż', 'INV/{YYYY}', NumberingReset::Yearly, InvoiceKind::Vat);
            self::fail('The pattern should be rejected.');
        } catch (InvoiceRuleViolation $violation) {
            self::assertSame(['invoice.error.series_counter_token'], $violation->keys());
            self::assertSame('pattern', $violation->violations[0]->field);
        }
    }

    public function testNumberIsFormattedFromAnyDateType(): void
    {
        $series = new NumberingSeries('Sprzedaż', 'FV/{YYYY}/{MM}/{nnnn}', NumberingReset::Monthly, InvoiceKind::Vat);

        self::assertSame('FV/2026/12/0007', $series->format(7, new DateTime('2026-12-19')));
    }
}
