<?php

declare(strict_types=1);

namespace App\Tests\Integration\Invoicing;

use App\Domain\Invoicing\Application\Data\InvoiceFormData;
use App\Domain\Invoicing\Application\Pipeline\CancelInvoice\CancelInvoiceCommand;
use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoiceKind;

final class CorrectionTest extends InvoicingTestCase
{
    public function testUnchangedCorrectionCannotBeIssued(): void
    {
        $correction = $this->correction($this->issue($this->draft([$this->item('100')])));
        $this->update($correction, static function (InvoiceFormData $data): void {
            $data->correctionReason = 'Błąd';
        });

        self::assertSame(['invoice.error.correction_no_change'], $this->violations(fn () => $this->issue($correction)));
    }

    public function testOnlyOneDraftCorrectionIsAllowed(): void
    {
        $invoice = $this->issue($this->draft([$this->item('100')]));
        $this->correction($invoice);

        self::assertSame(['invoice.error.correction_draft_exists'], $this->violations(fn () => $this->correction($invoice)));
    }

    public function testChainedCorrectionsBuildOnThePreviousVersion(): void
    {
        $invoice = $this->issue($this->draft([$this->item('100.55', quantity: '10'), $this->item('33.33', '5', '3')]));

        $buyerCorrection = $this->issue($this->update($this->correction($invoice), static function (InvoiceFormData $data): void {
            $data->correctionReason = 'Zmiana nazwy';
            $data->buyerName        = 'Gmina Nowa';
            $data->buyerTaxId       = '1111111111';
        }));
        self::assertSame('0.00', $buyerCorrection->getGrossTotal());
        self::assertSame('5261040828', $buyerCorrection->getBuyer()->getTaxId());

        $amountCorrection = $this->correction($this->reload($invoice));
        self::assertSame('Gmina Nowa', $amountCorrection->getBuyerBefore()->getName());

        $this->issue($this->update($amountCorrection, static function (InvoiceFormData $data): void {
            $data->correctionReason     = 'Rabat';
            $data->items[0]['quantity'] = '8';
        }));
        self::assertSame('-201.10', $amountCorrection->getNetTotal());
        self::assertSame('-247.36', $amountCorrection->getGrossTotal());
    }

    public function testFinalInvoiceSettlesCorrectedAdvance(): void
    {
        $advance = $this->advance('615');
        self::assertSame('500.00', $advance->getNetTotal());

        $correction = $this->issue($this->update($this->correction($advance), static function (InvoiceFormData $data): void {
            $data->correctionReason = 'Zwrot części';
            $data->advanceAmount    = '492';
        }));
        self::assertSame('-123.00', $correction->getGrossTotal());

        $advance = $this->reload($advance);
        $final   = $this->issue($this->finalFor($advance));
        self::assertSame('738.00', $final->getGrossTotal());

        self::assertSame(['invoice.error.invalid_advance'], $this->violations(fn () => $this->finalFor($advance)));
    }

    public function testAdvanceIsReleasedWhenItsFinalInvoiceIsCancelled(): void
    {
        $advance = $this->advance('615');
        $final   = $this->issue($this->finalFor($advance));

        self::assertSame(
            ['invoice.error.advance_settled'],
            $this->violations(fn () => $this->pipelines->cancel(new CancelInvoiceCommand($advance))),
        );

        $this->pipelines->cancel(new CancelInvoiceCommand($final));
        self::assertTrue($this->issue($this->finalFor($advance))->isIssued());
    }

    private function advance(string $amount): Invoice
    {
        return $this->issue($this->draft([$this->item('1000')], InvoiceKind::Advance, static function (InvoiceFormData $data) use ($amount): void {
            $data->advanceAmount = $amount;
        }));
    }

    private function finalFor(Invoice $advance): Invoice
    {
        return $this->draft([$this->item('1000')], InvoiceKind::Final, static function (InvoiceFormData $data) use ($advance): void {
            $data->issuedAt          = $data->saleDate = date('Y-m-d');
            $data->dueAt             = date('Y-m-d', strtotime('+14 days'));
            $data->advanceInvoiceIds = [$advance->getId()];
        });
    }
}
