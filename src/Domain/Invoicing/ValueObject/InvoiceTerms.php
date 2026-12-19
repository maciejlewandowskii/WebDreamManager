<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use App\Domain\Invoicing\Entity\CorrectionEffect;
use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\Entity\ExemptionBasisType;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\MarginScheme;
use App\Domain\Invoicing\Entity\PaymentMethod;
use DateTimeImmutable;

final readonly class InvoiceTerms
{
    /** @param list<ThirdParty> $thirdParties */
    public function __construct(
        public InvoiceKind $kind,
        public DateTimeImmutable $issuedAt,
        public DateTimeImmutable $dueAt,
        public string $currency = PolishVatRules::CURRENCY,
        public ?DateTimeImmutable $saleDate = null,
        public ?DateTimeImmutable $salePeriodStart = null,
        public ?DateTimeImmutable $salePeriodEnd = null,
        public PriceMethod $priceMethod = PriceMethod::Net,
        public VatRate $defaultVatRate = VatRate::Rate23,
        public PaymentMethod $paymentMethod = PaymentMethod::Transfer,
        public ?string $bankAccount = null,
        public ?string $bankName = null,
        public ?string $bankSwift = null,
        public ?string $paymentTerms = null,
        public ?string $notes = null,
        public ?string $placeOfIssue = null,
        public DocumentLanguage $language = DocumentLanguage::Polish,
        public bool $splitPayment = false,
        public bool $cashAccounting = false,
        public bool $selfBilling = false,
        public ?MarginScheme $marginScheme = null,
        public ?ExemptionBasisType $exemptionBasisType = null,
        public ?string $exemptionBasis = null,
        public ?string $advanceAmount = null,
        public ?string $correctionReason = null,
        public ?CorrectionEffect $correctionEffect = null,
        public bool $buyerLocalGovernmentUnit = false,
        public bool $buyerVatGroupMember = false,
        public array $thirdParties = [],
    ) {
    }
}
