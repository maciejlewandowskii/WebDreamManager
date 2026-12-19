<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Draft;

use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Invoicing\Application\Data\InvoiceFormData;
use App\Domain\Invoicing\Entity\CorrectionEffect;
use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\Entity\ExemptionBasisType;
use App\Domain\Invoicing\Entity\GtuCode;
use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Entity\MarginScheme;
use App\Domain\Invoicing\Entity\PaymentMethod;
use App\Domain\Invoicing\Port\InvoicingDefaultsInterface;
use App\Domain\Invoicing\Port\SellerProfileProviderInterface;
use App\Domain\Invoicing\Repository\InvoiceRepositoryInterface;
use App\Domain\Invoicing\Repository\NumberingSeriesRepositoryInterface;
use App\Domain\Invoicing\ValueObject\InvoiceLine;
use App\Domain\Invoicing\ValueObject\InvoiceTerms;
use App\Domain\Invoicing\ValueObject\PriceMethod;
use App\Domain\Invoicing\ValueObject\ThirdParty;
use App\Domain\Invoicing\ValueObject\VatRate;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use DateTimeImmutable;

final readonly class InvoiceDraftMapper
{
    public function __construct(
        private CustomerRepositoryInterface $customers,
        private ProjectRepositoryInterface $projects,
        private InvoiceRepositoryInterface $invoices,
        private NumberingSeriesRepositoryInterface $series,
        private SellerProfileProviderInterface $sellerProfile,
        private BuyerSnapshotFactory $buyerFactory,
        private InvoicingDefaultsInterface $defaults,
    ) {
    }

    public function create(InvoiceFormData $data): Invoice
    {
        $customer = $this->customers->findById($data->customerId);
        if ($customer === null) {
            throw InvoiceRuleViolation::single('invoice.error.customer_not_found', 'customerId');
        }

        $invoice = new Invoice($customer, InvoiceKind::tryFrom($data->kind) ?? InvoiceKind::Vat);
        $this->apply($invoice, $data);

        return $invoice;
    }

    public function apply(Invoice $invoice, InvoiceFormData $data): void
    {
        $invoice->assertDraft();

        $customer = $this->customers->findById($data->customerId);
        if ($customer !== null) {
            $invoice->setCustomer($customer);
        }

        $invoice->setProject($data->projectId !== '' ? $this->projects->findById($data->projectId) : null);
        $invoice->applyTerms($this->terms($invoice, $data));
        $invoice->replaceLines($this->lines($data));

        if ($invoice->getKind() === InvoiceKind::Final) {
            $available = $this->invoices->findSettleableAdvances($invoice->getCustomer(), $invoice->getCurrency(), $invoice);
            $selected  = array_filter($available, static fn (Invoice $advance): bool => in_array($advance->getId(), $data->advanceInvoiceIds, true));
            if (count($selected) !== count(array_unique($data->advanceInvoiceIds))) {
                throw InvoiceRuleViolation::single('invoice.error.invalid_advance', 'advanceInvoiceIds');
            }
            $invoice->settleAdvances(array_values($selected));
        }

        $series = $data->numberingSeriesId !== '' ? $this->series->findById($data->numberingSeriesId) : null;
        $invoice->selectNumberingSeries($series !== null && $series->appliesTo($invoice->getKind()) ? $series : null);

        if ($invoice->getKind() === InvoiceKind::Correction) {
            $invoice->refreshParties($invoice->getSeller(), $this->buyerFactory->forCorrection($invoice->getBuyerBefore(), $data));
        } else {
            $invoice->refreshParties($this->sellerProfile->seller(), $this->buyerFactory->fromFormData($invoice->getCustomer(), $data));
        }
    }

    /** @return list<InvoiceLine> */
    public function lines(InvoiceFormData $data): array
    {
        $lines = [];
        foreach ($data->items as $row) {
            $lines[] = new InvoiceLine(
                $this->string($row, 'description'),
                $this->decimal($row, 'quantity', '1'),
                $this->string($row, 'unit', $this->defaults->units()[0]),
                $this->decimal($row, 'unitPrice', '0'),
                VatRate::fromInput($this->string($row, 'taxRate', $data->defaultTaxRate)),
                $this->decimal($row, 'discountPercent', '0'),
                GtuCode::tryFrom($this->string($row, 'gtuCode')),
                in_array($row['annex15'] ?? false, [true, 1, '1', 'true', 'on'], true),
                $this->text($this->string($row, 'pkwiu')),
                $this->text($this->string($row, 'cnCode')),
            );
        }

        return $lines;
    }

    private function terms(Invoice $invoice, InvoiceFormData $data): InvoiceTerms
    {
        $issuedAt = $this->date($data->issuedAt) ?? new DateTimeImmutable('today');
        $kind     = $invoice->getKind() === InvoiceKind::Correction
            ? InvoiceKind::Correction
            : (InvoiceKind::tryFrom($data->kind) ?? InvoiceKind::Vat);

        return new InvoiceTerms(
            kind: $kind,
            issuedAt: $issuedAt,
            dueAt: $this->date($data->dueAt) ?? $issuedAt->modify(sprintf('+%d days', $this->defaults->paymentDays())),
            currency: strtoupper($data->currency),
            saleDate: $this->date($data->saleDate),
            salePeriodStart: $this->date($data->salePeriodStart),
            salePeriodEnd: $this->date($data->salePeriodEnd),
            priceMethod: PriceMethod::tryFrom($data->priceMethod) ?? PriceMethod::Net,
            defaultVatRate: VatRate::fromInput($data->defaultTaxRate),
            paymentMethod: PaymentMethod::tryFrom($data->paymentMethod) ?? PaymentMethod::Transfer,
            bankAccount: $this->text($data->bankAccount) ?? $this->sellerProfile->defaultBankAccount(),
            bankName: $this->text($data->bankName) ?? $this->sellerProfile->defaultBankName(),
            bankSwift: $this->text($data->bankSwift) ?? $this->sellerProfile->defaultBankSwift(),
            paymentTerms: $this->text($data->paymentTerms),
            notes: $this->text($data->notes),
            placeOfIssue: $this->text($data->placeOfIssue) ?? $this->sellerProfile->defaultPlaceOfIssue(),
            language: DocumentLanguage::tryFrom($data->language) ?? DocumentLanguage::Polish,
            splitPayment: $data->splitPayment,
            cashAccounting: $data->cashAccounting,
            selfBilling: $data->selfBilling,
            marginScheme: MarginScheme::tryFrom($data->marginScheme),
            exemptionBasisType: ExemptionBasisType::tryFrom($data->exemptionBasisType),
            exemptionBasis: $this->text($data->exemptionBasis),
            advanceAmount: $this->text($data->advanceAmount) !== null ? str_replace(',', '.', $data->advanceAmount) : null,
            correctionReason: $this->text($data->correctionReason),
            correctionEffect: CorrectionEffect::tryFrom($data->correctionEffect),
            buyerLocalGovernmentUnit: $data->buyerLocalGovernmentUnit,
            buyerVatGroupMember: $data->buyerVatGroupMember,
            thirdParties: array_map(static fn (array $row): ThirdParty => ThirdParty::fromArray($row), array_values($data->thirdParties)),
        );
    }

    private function date(string $value): ?DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false ? $date : null;
    }

    private function text(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /** @param array<string, mixed> $row */
    private function string(array $row, string $key, string $default = ''): string
    {
        $value = $row[$key] ?? $default;

        return is_scalar($value) && (string) $value !== '' ? trim((string) $value) : $default;
    }

    /** @param array<string, mixed> $row */
    private function decimal(array $row, string $key, string $default): string
    {
        return str_replace(',', '.', $this->string($row, $key, $default));
    }
}
