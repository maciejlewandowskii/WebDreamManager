<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Data;

use App\Domain\Invoicing\Entity\BuyerIdType;
use App\Domain\Invoicing\Entity\CorrectionEffect;
use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\Entity\ExemptionBasisType;
use App\Domain\Invoicing\Entity\GtuCode;
use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoiceItem;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\MarginScheme;
use App\Domain\Invoicing\Entity\PaymentMethod;
use App\Domain\Invoicing\Entity\ThirdPartyIdType;
use App\Domain\Invoicing\Entity\ThirdPartyRole;
use App\Domain\Invoicing\ValueObject\PriceMethod;
use App\Domain\Invoicing\ValueObject\ThirdParty;
use Symfony\Component\Validator\Constraints as Assert;

final class InvoiceFormData
{
    private const string AMOUNT_PATTERN = '/^\d{1,12}([.,]\d{1,2})?$/';

    #[Assert\NotBlank(message: 'Please select a customer.')]
    public string $customerId = '';

    public string $projectId = '';

    #[Assert\Choice(callback: [InvoiceKind::class, 'values'])]
    public string $kind = InvoiceKind::Vat->value;

    public string $numberingSeriesId = '';

    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Date()])]
    public string $issuedAt = '';

    #[Assert\Date]
    public string $saleDate = '';

    #[Assert\Date]
    public string $salePeriodStart = '';

    #[Assert\Date]
    public string $salePeriodEnd = '';

    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Date()])]
    public string $dueAt = '';

    #[Assert\Callback([InvoicingConstraints::class, 'currency'])]
    public string $currency = '';

    #[Assert\Choice(callback: [PriceMethod::class, 'values'])]
    public string $priceMethod = PriceMethod::Net->value;

    #[Assert\Callback([InvoicingConstraints::class, 'vatRate'])]
    public string $defaultTaxRate = '';

    #[Assert\Choice(callback: [PaymentMethod::class, 'values'])]
    public string $paymentMethod = PaymentMethod::Transfer->value;

    public string $notes = '';

    public string $paymentTerms = '';

    #[Assert\Callback([InvoicingConstraints::class, 'bankAccount'])]
    public string $bankAccount = '';

    #[Assert\Length(max: 150)]
    public string $bankName = '';

    #[Assert\Bic(mode: Assert\Bic::VALIDATION_MODE_CASE_INSENSITIVE)]
    public string $bankSwift = '';

    #[Assert\Length(max: 100)]
    public string $placeOfIssue = '';

    #[Assert\Choice(callback: [DocumentLanguage::class, 'values'])]
    public string $language = '';

    public bool $splitPayment = false;

    public bool $cashAccounting = false;

    public bool $selfBilling = false;

    #[Assert\Choice(callback: [self::class, 'marginSchemeChoices'])]
    public string $marginScheme = '';

    #[Assert\Choice(callback: [self::class, 'exemptionBasisTypeChoices'])]
    public string $exemptionBasisType = '';

    #[Assert\Length(max: 255)]
    public string $exemptionBasis = '';

    #[Assert\Choice(callback: [self::class, 'buyerIdTypeChoices'])]
    public string $buyerIdType = '';

    #[Assert\Length(max: 255)]
    public string $buyerName = '';

    #[Assert\Length(max: 50)]
    public string $buyerTaxId = '';

    #[Assert\Length(max: 500)]
    public string $buyerStreet = '';

    #[Assert\Length(max: 20)]
    public string $buyerPostalCode = '';

    #[Assert\Length(max: 100)]
    public string $buyerCity = '';

    #[Assert\Callback([InvoicingConstraints::class, 'country'])]
    public string $buyerCountryCode = '';

    public bool $buyerLocalGovernmentUnit = false;

    public bool $buyerVatGroupMember = false;

    /** @var array<int, array<string, mixed>> */
    #[Assert\Count(max: 100)]
    #[Assert\All([
        new Assert\Collection(fields: [
            'role'        => [new Assert\NotBlank(), new Assert\Choice(callback: [ThirdPartyRole::class, 'values'])],
            'name'        => [new Assert\NotBlank(), new Assert\Length(max: 255)],
            'idType'      => [new Assert\NotBlank(), new Assert\Choice(callback: [ThirdPartyIdType::class, 'values'])],
            'taxId'       => new Assert\Optional([new Assert\Length(max: 50)]),
            'countryCode' => new Assert\Optional([new Assert\Callback([InvoicingConstraints::class, 'country'])]),
            'street'      => new Assert\Optional([new Assert\Length(max: 500)]),
            'postalCode'  => new Assert\Optional([new Assert\Length(max: 20)]),
            'city'        => new Assert\Optional([new Assert\Length(max: 100)]),
            'share'       => new Assert\Optional([new Assert\Regex(pattern: '/^(100([.,]0{1,2})?|\d{1,2}([.,]\d{1,2})?)?$/', message: 'Enter a percentage between 0 and 100.')]),
        ]),
    ])]
    public array $thirdParties = [];

    #[Assert\Regex(pattern: self::AMOUNT_PATTERN, message: 'Enter a valid amount.')]
    public string $advanceAmount = '';

    /** @var list<string> */
    #[Assert\All([new Assert\Uuid()])]
    public array $advanceInvoiceIds = [];

    #[Assert\Length(max: 2000)]
    public string $correctionReason = '';

    #[Assert\Choice(callback: [self::class, 'correctionEffectChoices'])]
    public string $correctionEffect = '';

    /** @var array<int, array<string, mixed>> */
    #[Assert\Count(min: 1, minMessage: 'Add at least one line item.')]
    #[Assert\All([
        new Assert\Collection(fields: [
            'description'     => [new Assert\NotBlank(message: 'Description is required.'), new Assert\Length(max: 500)],
            'quantity'        => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('numeric'), new Assert\PositiveOrZero(), new Assert\LessThan(10000000000)]),
            'unit'            => [new Assert\NotBlank(), new Assert\Length(max: 20)],
            'unitPrice'       => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Regex(pattern: self::AMOUNT_PATTERN, message: 'Enter a valid price with up to 2 decimal places.')]),
            'taxRate'         => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Callback([InvoicingConstraints::class, 'vatRate'])]),
            'discountPercent' => new Assert\Optional([new Assert\Type('numeric'), new Assert\Range(min: 0, max: 100)]),
            'gtuCode'         => new Assert\Optional([new Assert\Choice(callback: [self::class, 'gtuChoices'])]),
            'annex15'         => new Assert\Optional(),
            'pkwiu'           => new Assert\Optional([new Assert\Length(max: 50)]),
            'cnCode'          => new Assert\Optional([new Assert\Length(max: 50)]),
        ]),
    ])]
    public array $items = [];

    public static function fromInvoice(Invoice $invoice): self
    {
        $data                     = new self();
        $data->customerId         = $invoice->getCustomer()->getId();
        $data->projectId          = $invoice->getProject()?->getId() ?? '';
        $data->kind               = $invoice->getKind()->value;
        $data->numberingSeriesId  = $invoice->getNumberingSeries()?->getId() ?? '';
        $data->issuedAt           = $invoice->getIssuedAt()->format('Y-m-d');
        $data->saleDate           = $invoice->getSaleDate()?->format('Y-m-d') ?? '';
        $data->salePeriodStart    = $invoice->getSalePeriodStart()?->format('Y-m-d') ?? '';
        $data->salePeriodEnd      = $invoice->getSalePeriodEnd()?->format('Y-m-d') ?? '';
        $data->dueAt              = $invoice->getDueAt()->format('Y-m-d');
        $data->currency           = $invoice->getCurrency();
        $data->priceMethod        = $invoice->getPriceMethod()->value;
        $data->defaultTaxRate     = $invoice->getDefaultVatRate()->value;
        $data->paymentMethod      = $invoice->getPaymentMethod()->value;
        $data->notes              = $invoice->getNotes() ?? '';
        $data->paymentTerms       = $invoice->getPaymentTerms() ?? '';
        $data->bankAccount        = $invoice->getBankAccount() ?? '';
        $data->bankName           = $invoice->getBankName() ?? '';
        $data->bankSwift          = $invoice->getBankSwift() ?? '';
        $data->placeOfIssue       = $invoice->getPlaceOfIssue() ?? '';
        $data->language           = $invoice->getLanguage()->value;
        $data->splitPayment       = $invoice->isSplitPayment();
        $data->cashAccounting     = $invoice->isCashAccounting();
        $data->selfBilling        = $invoice->isSelfBilling();
        $data->marginScheme       = $invoice->getMarginScheme()->value ?? '';
        $data->exemptionBasisType = $invoice->getExemptionBasisType()->value ?? '';
        $data->exemptionBasis     = $invoice->getExemptionBasis() ?? '';
        $data->advanceAmount      = $invoice->getAdvanceAmount() ?? '';
        $data->thirdParties       = array_map(
            static fn (ThirdParty $party): array => array_map(static fn (?string $value): string => $value ?? '', $party->toArray()),
            $invoice->getThirdParties(),
        );
        $data->buyerLocalGovernmentUnit = $invoice->isBuyerLocalGovernmentUnit();
        $data->buyerVatGroupMember      = $invoice->isBuyerVatGroupMember();
        $data->advanceInvoiceIds  = array_map(static fn (Invoice $advance): string => $advance->getId(), $invoice->getSettledAdvances());
        $data->correctionReason   = $invoice->getCorrectionReason() ?? '';
        $data->correctionEffect   = $invoice->getCorrectionEffect()->value ?? '';

        $buyer                  = $invoice->getBuyer();
        $data->buyerIdType      = $buyer->isEmpty() ? '' : $buyer->getIdType()->value;
        $data->buyerName        = $buyer->getName() ?? '';
        $data->buyerTaxId       = $buyer->getTaxId() ?? '';
        $data->buyerStreet      = $buyer->getStreet() ?? '';
        $data->buyerPostalCode  = $buyer->getPostalCode() ?? '';
        $data->buyerCity        = $buyer->getCity() ?? '';
        $data->buyerCountryCode = $buyer->getCountryCode() ?? '';

        $data->items = array_map(static fn (InvoiceItem $item): array => self::itemRow($item), $invoice->getLineItems());

        return $data;
    }

    /** @return array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string, discountPercent: string, gtuCode: string, annex15: bool, pkwiu: string, cnCode: string} */
    public static function itemRow(InvoiceItem $item): array
    {
        return [
            'description'     => $item->getDescription(),
            'quantity'        => $item->getQuantity(),
            'unit'            => $item->getUnit(),
            'unitPrice'       => $item->getUnitPrice(),
            'taxRate'         => $item->getVatRate()->value,
            'discountPercent' => $item->getDiscountPercent(),
            'gtuCode'         => $item->getGtuCode()->value ?? '',
            'annex15'         => $item->isAnnex15(),
            'pkwiu'           => $item->getPkwiu() ?? '',
            'cnCode'          => $item->getCnCode() ?? '',
        ];
    }

    /** @return list<string> */
    public static function marginSchemeChoices(): array
    {
        return ['', ...MarginScheme::values()];
    }

    /** @return list<string> */
    public static function exemptionBasisTypeChoices(): array
    {
        return ['', ...ExemptionBasisType::values()];
    }

    /** @return list<string> */
    public static function buyerIdTypeChoices(): array
    {
        return ['', ...BuyerIdType::values()];
    }

    /** @return list<string> */
    public static function correctionEffectChoices(): array
    {
        return ['', ...CorrectionEffect::values()];
    }

    /** @return list<string> */
    public static function gtuChoices(): array
    {
        return ['', ...GtuCode::values()];
    }
}
