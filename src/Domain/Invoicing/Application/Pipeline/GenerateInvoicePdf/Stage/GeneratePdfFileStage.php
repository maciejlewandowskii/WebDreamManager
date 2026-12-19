<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\GenerateInvoicePdf\Stage;

use App\Domain\Invoicing\Application\Pipeline\GenerateInvoicePdf\GenerateInvoicePdfCommand;
use App\Domain\Invoicing\Entity\InvoicePdfRecord;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Infrastructure\Pdf\DocumentPdfGenerator;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.generate_pdf', attributes: ['priority' => 200])]
final class GeneratePdfFileStage implements PipelineHandlerInterface
{
    public function __construct(private readonly DocumentPdfGenerator $pdfGenerator) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof GenerateInvoicePdfCommand);

        $invoice = $payload->invoice;
        if ($payload->duplicate && !$invoice->isIssued()) {
            throw InvoiceRuleViolation::single('invoice.error.duplicate_draft');
        }

        $colorMode     = $invoice->getCustomer()->getPdfColorMode()->value;
        $duplicateDate = $payload->duplicate ? new DateTimeImmutable('today') : null;
        $generated     = $this->pdfGenerator->generateForInvoice($invoice, $colorMode, $duplicateDate);

        $payload->result = new InvoicePdfRecord($invoice, $colorMode, $generated->filePath, $generated->fileName, $duplicateDate);

        return $payload;
    }
}
