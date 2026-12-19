<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Draft;

use App\Domain\Invoicing\Application\Data\InvoiceFormData;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Port\InvoicingDefaultsInterface;
use App\Domain\Invoicing\Port\SellerProfileProviderInterface;
use DateTimeImmutable;

final readonly class InvoiceFormDataFactory
{
    public function __construct(
        private InvoicingDefaultsInterface $defaults,
        private SellerProfileProviderInterface $sellerProfile,
    ) {
    }

    public function blank(InvoiceKind $kind = InvoiceKind::Vat): InvoiceFormData
    {
        $today = new DateTimeImmutable('today');

        $data                 = new InvoiceFormData();
        $data->kind           = $kind->value;
        $data->issuedAt       = $today->format('Y-m-d');
        $data->saleDate       = $today->format('Y-m-d');
        $data->dueAt          = $today->modify(sprintf('+%d days', $this->defaults->paymentDays()))->format('Y-m-d');
        $data->currency       = $this->defaults->currency();
        $data->defaultTaxRate = $this->defaults->vatRate()->value;
        $data->language       = $this->defaults->language()->value;
        $data->bankAccount    = $this->sellerProfile->defaultBankAccount() ?? '';
        $data->bankName       = $this->sellerProfile->defaultBankName() ?? '';
        $data->bankSwift      = $this->sellerProfile->defaultBankSwift() ?? '';
        $data->placeOfIssue   = $this->sellerProfile->defaultPlaceOfIssue() ?? '';

        return $data;
    }
}
