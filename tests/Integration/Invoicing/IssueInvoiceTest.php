<?php

declare(strict_types=1);

namespace App\Tests\Integration\Invoicing;

use App\Domain\Invoicing\Application\Data\InvoiceFormData;
use App\Domain\Invoicing\Application\Pipeline\CancelInvoice\CancelInvoiceCommand;

final class IssueInvoiceTest extends InvoicingTestCase
{
    public function testIssuingAssignsNumberAndTotals(): void
    {
        $invoice = $this->issue($this->draft([$this->item('100.55', quantity: '10'), $this->item('33.33', '5', '3')]));

        self::assertTrue($invoice->isIssued());
        self::assertMatchesRegularExpression('#^INV/2026/\d{4}$#', (string) $invoice->getNumber());
        self::assertSame('1105.49', $invoice->getNetTotal());
        self::assertSame('1341.76', $invoice->getGrossTotal());
        self::assertSame('5261040828', $invoice->getBuyer()->getTaxId());
        self::assertSame('5252248481', $invoice->getSeller()->getTaxId());
    }

    public function testMissingSellerNipBlocksIssuing(): void
    {
        $invoice = $this->draft([$this->item('100')]);
        $this->setting('COMPANY_NIP', null);

        self::assertSame(['invoice.error.seller_incomplete'], $this->violations(fn () => $this->issue($invoice)));
        self::assertTrue($invoice->isDraft());
    }

    public function testIssuedInvoiceIsImmutable(): void
    {
        $invoice = $this->issue($this->draft([$this->item('100')]));

        self::assertNotEmpty($this->violations(fn () => $this->issue($invoice)));
        self::assertSame(
            ['invoice.error.immutable'],
            $this->violations(fn () => $this->update($invoice, static function (InvoiceFormData $data): void {
                $data->notes = 'x';
            })),
        );
    }

    public function testForeignCurrencyVatIsConvertedToPln(): void
    {
        $invoice = $this->issue($this->draft([$this->item('100')], configure: static function (InvoiceFormData $data): void {
            $data->currency = 'EUR';
        }));

        self::assertSame('4.235900', $invoice->getExchangeRateValue());
        self::assertSame('97.43', $invoice->getVatTotalPln());
    }

    public function testJstInvoiceKeepsItsRecipient(): void
    {
        $invoice = $this->issue($this->draft([$this->item('100')], configure: static function (InvoiceFormData $data): void {
            $data->buyerLocalGovernmentUnit = true;
            $data->thirdParties             = [[
                'role' => 'jst_recipient', 'name' => 'Szkoła nr 1', 'idType' => 'internal', 'taxId' => '5261040828-12345',
                'countryCode' => 'PL', 'street' => '', 'postalCode' => '', 'city' => '', 'share' => '',
            ]];
        }));

        self::assertSame('5261040828-12345', $this->reload($invoice)->getThirdParties()[0]->taxId);
    }

    public function testOnlyUncorrectedInvoiceCanBeCancelled(): void
    {
        $invoice    = $this->issue($this->draft([$this->item('100')]));
        $correction = $this->correction($invoice);
        $this->issue($this->update($correction, static function (InvoiceFormData $data): void {
            $data->correctionReason       = 'Rabat';
            $data->items[0]['unitPrice'] = '90';
        }));

        self::assertSame(
            ['invoice.error.not_cancellable'],
            $this->violations(fn () => $this->pipelines->cancel(new CancelInvoiceCommand($invoice))),
        );
    }
}
