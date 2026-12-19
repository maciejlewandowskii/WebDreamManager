<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Invoicing\Infrastructure\DoctrineInvoiceRepository;
use App\Domain\Invoicing\ValueObject\ExchangeRate;
use App\Domain\Invoicing\ValueObject\InvoiceLine;
use App\Domain\Invoicing\ValueObject\InvoiceTerms;
use App\Domain\Invoicing\ValueObject\Money;
use App\Domain\Invoicing\ValueObject\PolishVatRules;
use App\Domain\Invoicing\ValueObject\PriceMethod;
use App\Domain\Invoicing\ValueObject\RuleViolation;
use App\Domain\Invoicing\ValueObject\TaxableLine;
use App\Domain\Invoicing\ValueObject\ThirdParty;
use App\Domain\Invoicing\ValueObject\VatBreakdown;
use App\Domain\Invoicing\ValueObject\VatRate;
use App\Domain\Project\Entity\Project;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: DoctrineInvoiceRepository::class)]
#[ORM\Table(name: 'invoices')]
#[ORM\HasLifecycleCallbacks]
class Invoice
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private Uuid $id;

    #[ORM\Column(type: 'string', length: 50, unique: true, nullable: true)]
    private ?string $number = null;

    #[ORM\Column(type: 'string', length: 20, enumType: InvoiceKind::class, options: ['default' => 'vat'])]
    private InvoiceKind $kind;

    #[ORM\ManyToOne(targetEntity: NumberingSeries::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?NumberingSeries $numberingSeries = null;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Customer $customer;

    #[ORM\ManyToOne(targetEntity: Project::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Project $project = null;

    #[ORM\Column(type: 'string', length: 50, enumType: InvoiceStatus::class)]
    private InvoiceStatus $status = InvoiceStatus::Draft;

    #[ORM\Column(type: 'date_immutable')]
    private DateTimeImmutable $issuedAt;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $saleDate = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $salePeriodStart = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $salePeriodEnd = null;

    #[ORM\Column(type: 'date_immutable')]
    private DateTimeImmutable $dueAt;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $placeOfIssue = null;

    #[ORM\Column(type: 'string', length: 150, nullable: true)]
    private ?string $issuerName = null;

    #[ORM\Column(type: 'string', length: 3, options: ['default' => 'PLN'])]
    private string $currency = PolishVatRules::CURRENCY;

    #[ORM\Column(type: 'string', length: 10, enumType: PriceMethod::class, options: ['default' => 'net'])]
    private PriceMethod $priceMethod = PriceMethod::Net;

    #[ORM\Column(type: 'string', length: 10, enumType: VatRate::class, options: ['default' => '23'])]
    private VatRate $defaultVatRate = VatRate::Rate23;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 6, nullable: true)]
    private ?string $exchangeRate = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $exchangeRateTable = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $exchangeRateDate = null;

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, options: ['default' => '0'])]
    private string $netTotal = '0.00';

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, options: ['default' => '0'])]
    private string $vatTotal = '0.00';

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, options: ['default' => '0'])]
    private string $grossTotal = '0.00';

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, nullable: true)]
    private ?string $vatTotalPln = null;

    /** @var list<array<string, mixed>> */
    #[ORM\Column(type: 'json', options: ['default' => '[]'])]
    private array $vatSummary = [];

    #[ORM\Column(type: 'string', length: 20, enumType: PaymentMethod::class, options: ['default' => 'transfer'])]
    private PaymentMethod $paymentMethod = PaymentMethod::Transfer;

    #[ORM\Column(type: 'string', length: 200, nullable: true)]
    private ?string $bankAccount = null;

    #[ORM\Column(type: 'string', length: 150, nullable: true)]
    private ?string $bankName = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $bankSwift = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $paymentTerms = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, options: ['default' => '0'])]
    private string $paidAmount = '0.00';

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $paidAt = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $splitPayment = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $cashAccounting = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $selfBilling = false;

    #[ORM\Column(type: 'string', length: 30, nullable: true, enumType: MarginScheme::class)]
    private ?MarginScheme $marginScheme = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true, enumType: ExemptionBasisType::class)]
    private ?ExemptionBasisType $exemptionBasisType = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $exemptionBasis = null;

    #[ORM\Embedded(class: PartySnapshot::class, columnPrefix: 'seller_')]
    private PartySnapshot $seller;

    #[ORM\Embedded(class: PartySnapshot::class, columnPrefix: 'buyer_')]
    private PartySnapshot $buyer;

    #[ORM\Embedded(class: PartySnapshot::class, columnPrefix: 'buyer_before_')]
    private PartySnapshot $buyerBefore;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $buyerLocalGovernmentUnit = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $buyerVatGroupMember = false;

    /** @var list<array<string, mixed>> */
    #[ORM\Column(type: 'json', options: ['default' => '[]'])]
    private array $thirdParties = [];

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'corrections')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Invoice $correctedInvoice = null;

    /** @var Collection<int, Invoice> */
    #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'correctedInvoice')]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $corrections;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $correctionReason = null;

    #[ORM\Column(type: 'string', length: 30, nullable: true, enumType: CorrectionEffect::class)]
    private ?CorrectionEffect $correctionEffect = null;

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, nullable: true)]
    private ?string $advanceAmount = null;

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, nullable: true)]
    private ?string $advanceAmountBefore = null;

    /** @var Collection<int, Invoice> */
    #[ORM\ManyToMany(targetEntity: self::class)]
    #[ORM\JoinTable(name: 'invoice_settled_advances')]
    #[ORM\JoinColumn(name: 'final_invoice_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'advance_invoice_id', referencedColumnName: 'id')]
    private Collection $settledAdvances;

    #[ORM\Column(type: 'string', length: 5, enumType: DocumentLanguage::class, options: ['default' => 'pl'])]
    private DocumentLanguage $language = DocumentLanguage::Polish;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $stripeSessionId = null;

    #[ORM\Column(type: 'string', length: 100, unique: true, nullable: true)]
    private ?string $paymentToken = null;

    /** @var Collection<int, InvoiceItem> */
    #[ORM\OneToMany(targetEntity: InvoiceItem::class, mappedBy: 'invoice', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['beforeCorrection' => 'DESC', 'sortOrder' => 'ASC'])]
    private Collection $items;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    /** @var array<int, array<string, mixed>>|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $itemsSnapshot = [];

    public function __construct(Customer $customer, InvoiceKind $kind = InvoiceKind::Vat)
    {
        $this->customer        = $customer;
        $this->kind            = $kind;
        $this->items           = new ArrayCollection();
        $this->settledAdvances = new ArrayCollection();
        $this->corrections     = new ArrayCollection();
        $this->seller          = new PartySnapshot();
        $this->buyer           = new PartySnapshot();
        $this->buyerBefore     = new PartySnapshot();
        $this->issuedAt        = new DateTimeImmutable('today');
        $this->dueAt           = $this->issuedAt;
        $this->createdAt       = new DateTimeImmutable();
        $this->updatedAt       = new DateTimeImmutable();
    }

    public static function correctionOf(self $original, DateTimeImmutable $issuedAt): self
    {
        if (!$original->isCorrectable()) {
            throw InvoiceRuleViolation::single('invoice.error.not_correctable');
        }

        $previous   = $original->latestVersion();
        $correction = new self($original->customer, InvoiceKind::Correction);
        $correction->project                  = $original->project;
        $correction->correctedInvoice         = $original;
        $correction->currency                 = $previous->currency;
        $correction->priceMethod              = $previous->priceMethod;
        $correction->defaultVatRate           = $previous->defaultVatRate;
        $correction->issuedAt                 = $issuedAt;
        $correction->saleDate                 = $previous->saleDate;
        $correction->salePeriodStart          = $previous->salePeriodStart;
        $correction->salePeriodEnd            = $previous->salePeriodEnd;
        $correction->dueAt                    = $issuedAt->modify(sprintf('+%d days', $previous->getPaymentDays()));
        $correction->paymentMethod            = $previous->paymentMethod;
        $correction->bankAccount              = $previous->bankAccount;
        $correction->bankName                 = $previous->bankName;
        $correction->bankSwift                = $previous->bankSwift;
        $correction->placeOfIssue             = $previous->placeOfIssue;
        $correction->language                 = $previous->language;
        $correction->splitPayment             = $previous->splitPayment;
        $correction->cashAccounting           = $previous->cashAccounting;
        $correction->selfBilling              = $previous->selfBilling;
        $correction->marginScheme             = $previous->marginScheme;
        $correction->exemptionBasisType       = $previous->exemptionBasisType;
        $correction->exemptionBasis           = $previous->exemptionBasis;
        $correction->seller                   = clone $previous->seller;
        $correction->buyer                    = clone $previous->buyer;
        $correction->buyerBefore              = clone $previous->buyer;
        $correction->buyerLocalGovernmentUnit = $previous->buyerLocalGovernmentUnit;
        $correction->buyerVatGroupMember      = $previous->buyerVatGroupMember;
        $correction->thirdParties             = $previous->thirdParties;
        $correction->advanceAmount            = $previous->advanceAmount;
        $correction->advanceAmountBefore      = $previous->advanceAmount;
        $correction->correctionEffect         = CorrectionEffect::CorrectionPeriod;
        $correction->exchangeRate             = $original->exchangeRate;
        $correction->exchangeRateTable        = $original->exchangeRateTable;
        $correction->exchangeRateDate         = $original->exchangeRateDate;

        foreach ($previous->getLines() as $index => $line) {
            $correction->items->add(new InvoiceItem($correction, $line, $index, true));
            $correction->items->add(new InvoiceItem($correction, $line, $index));
        }

        $original->corrections->add($correction);
        $correction->recalculate();

        return $correction;
    }

    #[ORM\PreUpdate]
    #[ORM\PrePersist]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }

    public function applyTerms(InvoiceTerms $terms): void
    {
        $this->assertDraft();

        if ($this->kind === InvoiceKind::Correction xor $terms->kind === InvoiceKind::Correction) {
            throw InvoiceRuleViolation::single('invoice.error.kind_change_not_allowed');
        }

        $this->kind               = $terms->kind;
        $this->issuedAt           = $terms->issuedAt;
        $this->dueAt              = $terms->dueAt;
        $this->saleDate           = $terms->saleDate;
        $this->salePeriodStart    = $terms->salePeriodStart;
        $this->salePeriodEnd      = $terms->salePeriodEnd;
        $this->priceMethod        = $terms->priceMethod;
        $this->defaultVatRate     = $terms->defaultVatRate;
        $this->paymentMethod      = $terms->paymentMethod;
        $this->bankAccount        = $terms->bankAccount;
        $this->bankName           = $terms->bankName;
        $this->bankSwift          = $terms->bankSwift;
        $this->paymentTerms       = $terms->paymentTerms;
        $this->notes              = $terms->notes;
        $this->placeOfIssue       = $terms->placeOfIssue;
        $this->language           = $terms->language;
        $this->splitPayment       = $terms->splitPayment;
        $this->cashAccounting     = $terms->cashAccounting;
        $this->selfBilling        = $terms->selfBilling;
        $this->marginScheme       = $terms->marginScheme;
        $this->exemptionBasisType = $terms->exemptionBasisType;
        $this->exemptionBasis     = $terms->exemptionBasis;
        $this->buyerLocalGovernmentUnit = $terms->buyerLocalGovernmentUnit;
        $this->buyerVatGroupMember      = $terms->buyerVatGroupMember;
        $this->thirdParties             = array_map(static fn (ThirdParty $party): array => $party->toArray(), $terms->thirdParties);
        $this->advanceAmount            = $this->documentedKind() === InvoiceKind::Advance && $terms->advanceAmount !== null
            ? Money::fromDecimal($terms->advanceAmount, $terms->currency)->toDecimal()
            : null;

        if ($this->kind === InvoiceKind::Correction) {
            $this->correctionReason = $terms->correctionReason;
            $this->correctionEffect = $terms->correctionEffect;
        } elseif ($this->currency !== strtoupper($terms->currency)) {
            $this->currency          = strtoupper($terms->currency);
            $this->exchangeRate      = null;
            $this->exchangeRateTable = null;
            $this->exchangeRateDate  = null;
        }

        if ($this->kind !== InvoiceKind::Final) {
            $this->settledAdvances->clear();
        }

        if (!$this->isForeignCurrency()) {
            $this->applyExchangeRate(null);
        }

        $this->recalculate();
    }

    /** @param list<InvoiceLine> $lines */
    public function replaceLines(array $lines): void
    {
        $this->assertDraft();

        foreach ($this->getLineItems() as $item) {
            $this->items->removeElement($item);
        }

        foreach ($lines as $index => $line) {
            $this->items->add(new InvoiceItem($this, $line, $index));
        }

        $this->recalculate();
    }

    /** @param list<Invoice> $advances */
    public function settleAdvances(array $advances): void
    {
        $this->assertDraft();

        $this->settledAdvances->clear();
        if ($this->kind !== InvoiceKind::Final) {
            $this->recalculate();

            return;
        }

        foreach ($advances as $advance) {
            if ($advance->kind !== InvoiceKind::Advance
                || !$advance->isIssued()
                || $advance->status === InvoiceStatus::Cancelled
                || $advance->customer->getId() !== $this->customer->getId()
                || $advance->currency !== $this->currency) {
                throw InvoiceRuleViolation::single('invoice.error.invalid_advance', 'advanceInvoiceIds');
            }
            $this->settledAdvances->add($advance);
        }

        $this->recalculate();
    }

    public function selectNumberingSeries(?NumberingSeries $series): void
    {
        $this->assertDraft();

        if ($series !== null && !$series->appliesTo($this->kind)) {
            throw InvoiceRuleViolation::single('invoice.error.series_kind', 'numberingSeriesId');
        }

        $this->numberingSeries = $series;
    }

    public function refreshParties(PartySnapshot $seller, PartySnapshot $buyer): void
    {
        $this->assertDraft();

        $this->seller = $seller;
        $this->buyer  = $buyer;
    }

    public function applyExchangeRate(?ExchangeRate $rate): void
    {
        $this->assertDraft();

        $this->exchangeRate      = $rate?->rate;
        $this->exchangeRateTable = $rate?->tableNumber;
        $this->exchangeRateDate  = $rate?->effectiveDate;

        $this->recalculate();
    }

    public function issue(string $number, NumberingSeries $series, ?string $issuerName): void
    {
        $this->assertDraft();

        if (!$series->appliesTo($this->kind)) {
            throw InvoiceRuleViolation::single('invoice.error.series_kind', 'numberingSeriesId');
        }

        $violations = $this->issuabilityViolations();
        if ($violations !== []) {
            throw new InvoiceRuleViolation($violations);
        }

        $this->number          = $number;
        $this->numberingSeries = $series;
        $this->issuerName      = $issuerName;
        $this->status          = InvoiceStatus::Issued;
    }

    public function markSent(): void
    {
        if ($this->status === InvoiceStatus::Issued) {
            $this->status = InvoiceStatus::Sent;
        }
    }

    public function cancel(): void
    {
        if (!$this->isCancellable()) {
            throw InvoiceRuleViolation::single('invoice.error.not_cancellable');
        }

        $this->status = InvoiceStatus::Cancelled;
    }

    public function registerPayment(Money $amount, DateTimeImmutable $paidAt): void
    {
        if (!$this->isIssued() || $this->status === InvoiceStatus::Cancelled) {
            throw InvoiceRuleViolation::single('invoice.error.payment_not_allowed');
        }

        if (!$amount->isPositive()) {
            throw InvoiceRuleViolation::single('invoice.error.payment_amount');
        }

        $this->paidAmount = $this->paidMoney()->add($amount)->toDecimal();
        $this->paidAt     = $paidAt;

        if ($this->getSettlementStatus() === SettlementStatus::Paid) {
            $this->status = InvoiceStatus::Paid;
        }
    }

    public function markPaid(DateTimeImmutable $paidAt): void
    {
        $due = $this->getAmountDue();
        if ($due->isPositive()) {
            $this->registerPayment($due, $paidAt);

            return;
        }

        if ($this->isIssued() && $this->status !== InvoiceStatus::Cancelled) {
            $this->paidAt = $paidAt;
            $this->status = InvoiceStatus::Paid;
        }
    }

    /** Problems tied to a form field block saving; the others only block issuing. */
    public function assertFormValid(): void
    {
        $violations = array_values(array_filter(
            $this->issuabilityViolations(),
            static fn (RuleViolation $violation): bool => $violation->field !== null,
        ));

        if ($violations !== []) {
            throw new InvoiceRuleViolation($violations);
        }
    }

    public function isForeignCurrency(): bool
    {
        return $this->currency !== PolishVatRules::CURRENCY;
    }

    /** @return list<RuleViolation> */
    public function issuabilityViolations(): array
    {
        return array_values(array_filter([
            ...$this->partyViolations(),
            ...$this->dateViolations(),
            ...$this->vatViolations(),
            ...$this->thirdPartyViolations(),
            ...$this->kindViolations(),
        ]));
    }

    /** @return list<RuleViolation|null> */
    private function partyViolations(): array
    {
        $sellerNip = $this->seller->getTaxId();

        return [
            $this->seller->isEmpty() || $sellerNip === null || !TaxIdentifier::isValidNip($sellerNip)
                ? new RuleViolation('invoice.error.seller_incomplete') : null,
            $this->buyer->isEmpty() ? new RuleViolation('invoice.error.buyer_name', 'buyerName') : null,
            !$this->buyer->hasValidTaxId() ? new RuleViolation('invoice.error.buyer_tax_id', 'buyerTaxId') : null,
        ];
    }

    /** @return list<RuleViolation|null> */
    private function dateViolations(): array
    {
        $periodIncomplete = ($this->salePeriodStart === null) !== ($this->salePeriodEnd === null);
        $periodReversed   = $this->salePeriodStart !== null && $this->salePeriodEnd !== null && $this->salePeriodEnd < $this->salePeriodStart;

        return [
            $this->dueAt < $this->issuedAt ? new RuleViolation('invoice.error.due_before_issue', 'dueAt') : null,
            $periodIncomplete || $periodReversed ? new RuleViolation('invoice.error.sale_period', 'salePeriodEnd') : null,
        ];
    }

    /** @return list<RuleViolation|null> */
    private function vatViolations(): array
    {
        $rates       = array_map(static fn (InvoiceItem $item): VatRate => $item->getVatRate(), $this->getLineItems());
        $hasMargin   = in_array(VatRate::Margin, $rates, true);
        $onlyMargin  = array_all($rates, static fn (VatRate $rate): bool => $rate === VatRate::Margin);
        $marginValid = $this->marginScheme !== null ? $onlyMargin : !$hasMargin;
        $needsEuVat  = array_any($rates, static fn (VatRate $rate): bool => $rate->requiresEuVatBuyer());

        return [
            $rates === [] ? new RuleViolation('invoice.error.no_items', 'items') : null,
            ...PolishVatRules::exemptionBasisViolations($rates, $this->exemptionBasisType, $this->exemptionBasis),
            !$marginValid ? new RuleViolation('invoice.error.margin_scheme', 'marginScheme') : null,
            $needsEuVat && $this->buyer->getIdType() !== BuyerIdType::EuVat
                ? new RuleViolation('invoice.error.eu_buyer_required', 'buyerIdType') : null,
            in_array(VatRate::ReverseCharge, $rates, true) && $this->buyer->getIdType() !== BuyerIdType::Nip
                ? new RuleViolation('invoice.error.reverse_charge_buyer', 'buyerIdType') : null,
            $this->isForeignCurrency() && $this->kind->isFiscal() && $this->exchangeRate === null
                ? new RuleViolation('invoice.error.exchange_rate_missing') : null,
        ];
    }

    /** @return list<RuleViolation|null> */
    private function thirdPartyViolations(): array
    {
        $parties    = $this->getThirdParties();
        $violations = array_map(
            static fn (ThirdParty $party, int $index): ?RuleViolation => $party->isValid()
                ? null
                : new RuleViolation('invoice.error.third_party', sprintf('thirdParties[%d][taxId]', $index)),
            $parties,
            array_keys($parties),
        );

        $roles        = array_map(static fn (ThirdParty $party): ThirdPartyRole => $party->role, $parties);
        $violations[] = $this->buyerLocalGovernmentUnit && !in_array(ThirdPartyRole::LocalGovernmentRecipient, $roles, true)
            ? new RuleViolation('invoice.error.jst_recipient', 'buyerLocalGovernmentUnit') : null;
        $violations[] = $this->buyerVatGroupMember && !in_array(ThirdPartyRole::VatGroupRecipient, $roles, true)
            ? new RuleViolation('invoice.error.gv_recipient', 'buyerVatGroupMember') : null;

        return $violations;
    }

    public function isDraft(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    public function isIssued(): bool
    {
        return $this->status !== InvoiceStatus::Draft;
    }

    public function isDeletable(): bool
    {
        return $this->isDraft();
    }

    public function isCancellable(): bool
    {
        return $this->status === InvoiceStatus::Issued
            && !$this->paidMoney()->isPositive()
            && !array_any($this->getCorrections(), static fn (self $correction): bool => $correction->status !== InvoiceStatus::Cancelled)
            && ($this->correctedInvoice === null || $this->correctedInvoice->latestVersion() === $this);
    }

    public function isCorrectable(): bool
    {
        return $this->kind->isCorrectable() && $this->isIssued() && $this->status !== InvoiceStatus::Cancelled;
    }

    public function acceptsPayments(): bool
    {
        return $this->isIssued() && $this->status !== InvoiceStatus::Cancelled && $this->getAmountDue()->isPositive();
    }

    public function requiresSplitPayment(): bool
    {
        if ($this->kind === InvoiceKind::Correction) {
            return $this->correctedInvoice !== null && $this->correctedInvoice->splitPayment;
        }

        if (!$this->hasAnnex15Goods()) {
            return false;
        }

        $grossPln = $this->grossInPln();

        return $grossPln !== null && $grossPln->greaterThanOrEqual(PolishVatRules::splitPaymentThreshold());
    }

    public function hasAnnex15Goods(): bool
    {
        return array_any($this->getLineItems(), static fn (InvoiceItem $item): bool => $item->isAnnex15());
    }

    public function isReverseCharge(): bool
    {
        return array_any($this->getLineItems(), static fn (InvoiceItem $item): bool => $item->getVatRate()->isReverseCharge());
    }

    public function hasExemptItems(): bool
    {
        return array_any($this->getLineItems(), static fn (InvoiceItem $item): bool => $item->getVatRate() === VatRate::Exempt);
    }

    public function taxPointDate(): DateTimeImmutable
    {
        $supplyDate = $this->saleDate ?? $this->salePeriodEnd ?? $this->issuedAt;

        if ($this->kind === InvoiceKind::Advance) {
            return $supplyDate;
        }

        return $this->issuedAt < $supplyDate ? $this->issuedAt : $supplyDate;
    }

    public function getVatBreakdown(): VatBreakdown
    {
        return VatBreakdown::fromArray($this->vatSummary, $this->currency);
    }

    public function getOrderBreakdown(): VatBreakdown
    {
        return VatBreakdown::calculate($this->taxableLines($this->getLineItems()), $this->priceMethod, $this->currency);
    }

    public function getBreakdownBeforeCorrection(): VatBreakdown
    {
        return $this->documentedBreakdown($this->getBeforeItems(), $this->advanceAmountBefore)->withExchangeRate($this->getExchangeRate());
    }

    public function getBreakdownAfterCorrection(): VatBreakdown
    {
        return $this->documentedBreakdown($this->getLineItems(), $this->advanceAmount)->withExchangeRate($this->getExchangeRate());
    }

    public function getSettledAdvancesBreakdown(): VatBreakdown
    {
        $final = $this->kind === InvoiceKind::Correction && $this->correctedInvoice !== null ? $this->correctedInvoice : $this;
        $total = VatBreakdown::empty($this->currency);
        foreach ($final->settledAdvances as $advance) {
            $total = $total->add($advance->getBreakdownAsOf($final->issuedAt));
        }

        return $total;
    }

    public function getBreakdownAsOf(DateTimeImmutable $date): VatBreakdown
    {
        $total = $this->getVatBreakdown();
        foreach ($this->effectiveCorrections() as $correction) {
            if ($correction->issuedAt <= $date) {
                $total = $total->add($correction->getVatBreakdown());
            }
        }

        return $total;
    }

    public function documentedKind(): InvoiceKind
    {
        return $this->kind === InvoiceKind::Correction && $this->correctedInvoice !== null ? $this->correctedInvoice->kind : $this->kind;
    }

    public function latestVersion(): self
    {
        $corrections = $this->effectiveCorrections();

        return $corrections !== [] ? $corrections[count($corrections) - 1] : $this;
    }

    public function getGrossMoney(): Money
    {
        return Money::fromDecimal($this->grossTotal, $this->currency);
    }

    public function getAmountDue(): Money
    {
        return $this->getGrossMoney()->subtract($this->paidMoney());
    }

    public function getSettlementStatus(): SettlementStatus
    {
        $paid = $this->paidMoney();
        if (!$paid->isPositive()) {
            return $this->getGrossMoney()->isPositive() ? SettlementStatus::Unpaid : SettlementStatus::Paid;
        }

        return $paid->greaterThanOrEqual($this->getGrossMoney()) ? SettlementStatus::Paid : SettlementStatus::Partial;
    }

    public function getExchangeRate(): ?ExchangeRate
    {
        if ($this->exchangeRate === null || $this->exchangeRateTable === null || $this->exchangeRateDate === null) {
            return null;
        }

        return new ExchangeRate($this->currency, $this->exchangeRate, $this->exchangeRateTable, $this->exchangeRateDate);
    }

    public function getDisplayNumber(): string
    {
        return $this->number ?? 'DRAFT-' . (isset($this->id) ? strtoupper(substr((string) $this->id, 0, 8)) : 'NEW');
    }

    /** @return list<InvoiceItem> */
    public function getLineItems(): array
    {
        return array_values($this->items->filter(static fn (InvoiceItem $item): bool => !$item->isBeforeCorrection())->toArray());
    }

    /** @return list<InvoiceItem> */
    public function getBeforeItems(): array
    {
        return array_values($this->items->filter(static fn (InvoiceItem $item): bool => $item->isBeforeCorrection())->toArray());
    }

    /** @return list<InvoiceLine> */
    public function getLines(): array
    {
        return array_map(static fn (InvoiceItem $item): InvoiceLine => $item->toLine(), $this->getLineItems());
    }

    /** @return array<int, array<string, mixed>>|null */
    public function getItemsSnapshot(): ?array
    {
        return $this->itemsSnapshot;
    }

    public function getId(): string
    {
        return (string) $this->id;
    }

    public function getNumber(): ?string
    {
        return $this->number;
    }

    public function getKind(): InvoiceKind
    {
        return $this->kind;
    }

    public function getNumberingSeries(): ?NumberingSeries
    {
        return $this->numberingSeries;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function setCustomer(Customer $customer): void
    {
        $this->assertDraft();

        if ($this->kind === InvoiceKind::Correction && $customer->getId() !== $this->customer->getId()) {
            throw InvoiceRuleViolation::single('invoice.error.kind_change_not_allowed');
        }

        $this->customer = $customer;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): void
    {
        $this->project = $project;
    }

    public function getStatus(): InvoiceStatus
    {
        return $this->status;
    }

    public function getIssuedAt(): DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function getSaleDate(): ?DateTimeImmutable
    {
        return $this->saleDate;
    }

    public function getSalePeriodStart(): ?DateTimeImmutable
    {
        return $this->salePeriodStart;
    }

    public function getSalePeriodEnd(): ?DateTimeImmutable
    {
        return $this->salePeriodEnd;
    }

    public function getDueAt(): DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function getPaymentDays(): int
    {
        return max(0, (int) $this->issuedAt->diff($this->dueAt)->format('%r%a'));
    }

    public function getPlaceOfIssue(): ?string
    {
        return $this->placeOfIssue;
    }

    public function getIssuerName(): ?string
    {
        return $this->issuerName;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getPriceMethod(): PriceMethod
    {
        return $this->priceMethod;
    }

    public function getDefaultVatRate(): VatRate
    {
        return $this->defaultVatRate;
    }

    public function getExchangeRateValue(): ?string
    {
        return $this->exchangeRate;
    }

    public function getExchangeRateTable(): ?string
    {
        return $this->exchangeRateTable;
    }

    public function getExchangeRateDate(): ?DateTimeImmutable
    {
        return $this->exchangeRateDate;
    }

    public function getNetTotal(): string
    {
        return $this->netTotal;
    }

    public function getVatTotal(): string
    {
        return $this->vatTotal;
    }

    public function getGrossTotal(): string
    {
        return $this->grossTotal;
    }

    public function getVatTotalPln(): ?string
    {
        return $this->vatTotalPln;
    }

    public function getPaymentMethod(): PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function getBankAccount(): ?string
    {
        return $this->bankAccount;
    }

    public function getBankName(): ?string
    {
        return $this->bankName;
    }

    public function getBankSwift(): ?string
    {
        return $this->bankSwift;
    }

    public function getPaymentTerms(): ?string
    {
        return $this->paymentTerms;
    }

    public function setPaymentTerms(?string $paymentTerms): void
    {
        $this->assertDraft();
        $this->paymentTerms = $paymentTerms;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->assertDraft();
        $this->notes = $notes;
    }

    public function getPaidAmount(): string
    {
        return $this->paidAmount;
    }

    public function getPaidAt(): ?DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function isSplitPayment(): bool
    {
        return $this->splitPayment;
    }

    public function isCashAccounting(): bool
    {
        return $this->cashAccounting;
    }

    public function isSelfBilling(): bool
    {
        return $this->selfBilling;
    }

    public function getMarginScheme(): ?MarginScheme
    {
        return $this->marginScheme;
    }

    public function getExemptionBasisType(): ?ExemptionBasisType
    {
        return $this->exemptionBasisType;
    }

    public function getExemptionBasis(): ?string
    {
        return $this->exemptionBasis;
    }

    public function getSeller(): PartySnapshot
    {
        return $this->seller;
    }

    public function getBuyer(): PartySnapshot
    {
        return $this->buyer;
    }

    public function getBuyerBefore(): PartySnapshot
    {
        return $this->buyerBefore;
    }

    public function isBuyerCorrected(): bool
    {
        return $this->kind === InvoiceKind::Correction && !$this->buyer->equals($this->buyerBefore);
    }

    public function isBuyerLocalGovernmentUnit(): bool
    {
        return $this->buyerLocalGovernmentUnit;
    }

    public function isBuyerVatGroupMember(): bool
    {
        return $this->buyerVatGroupMember;
    }

    /** @return list<ThirdParty> */
    public function getThirdParties(): array
    {
        return array_map(static fn (array $party): ThirdParty => ThirdParty::fromArray($party), $this->thirdParties);
    }

    /** @return list<Invoice> */
    public function getCorrections(): array
    {
        return array_values($this->corrections->toArray());
    }

    public function getCorrectedInvoice(): ?Invoice
    {
        return $this->correctedInvoice;
    }

    public function getCorrectionReason(): ?string
    {
        return $this->correctionReason;
    }

    public function getCorrectionEffect(): ?CorrectionEffect
    {
        return $this->correctionEffect;
    }

    public function getAdvanceAmount(): ?string
    {
        return $this->advanceAmount;
    }

    public function getAdvanceAmountBefore(): ?string
    {
        return $this->advanceAmountBefore;
    }

    /** @return list<Invoice> */
    public function getSettledAdvances(): array
    {
        return array_values($this->settledAdvances->toArray());
    }

    public function getLanguage(): DocumentLanguage
    {
        return $this->language;
    }

    /** @return Collection<int, InvoiceItem> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function getStripeSessionId(): ?string
    {
        return $this->stripeSessionId;
    }

    public function setStripeSessionId(?string $stripeSessionId): void
    {
        $this->stripeSessionId = $stripeSessionId;
    }

    public function getPaymentToken(): ?string
    {
        return $this->paymentToken;
    }

    public function setPaymentToken(string $paymentToken): void
    {
        $this->paymentToken = $paymentToken;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function assertDraft(): void
    {
        if (!$this->isDraft()) {
            throw InvoiceRuleViolation::single('invoice.error.immutable');
        }
    }

    private function recalculate(): void
    {
        $rate  = $this->getExchangeRate();
        $lines = $this->getLineItems();
        foreach ([...$this->getBeforeItems(), ...$lines] as $item) {
            $item->applyAmounts($item->toLine()->taxable()->amounts($this->priceMethod, $this->currency));
        }

        $breakdown = $this->documentedBreakdown($lines, $this->advanceAmount);
        if ($this->kind === InvoiceKind::Correction) {
            $breakdown = $breakdown->subtract($this->documentedBreakdown($this->getBeforeItems(), $this->advanceAmountBefore))->withoutZeroLines();
        }
        $breakdown = $breakdown->withExchangeRate($rate);

        $this->vatSummary  = $breakdown->toArray();
        $this->netTotal    = $breakdown->netTotal()->toDecimal();
        $this->vatTotal    = $breakdown->vatTotal()->toDecimal();
        $this->grossTotal  = $breakdown->grossTotal()->toDecimal();
        $this->vatTotalPln = $this->isForeignCurrency() ? $breakdown->vatTotalPln()?->toDecimal() : null;

        if ($this->requiresSplitPayment()) {
            $this->splitPayment = true;
        }

        $this->itemsSnapshot = array_map(static fn (InvoiceItem $item): array => [
            'description' => $item->getDescription(),
            'qty'         => $item->getQuantity(),
            'unit'        => $item->getUnit(),
            'price'       => $item->getUnitPrice(),
            'discount'    => $item->getDiscountPercent(),
            'taxRate'     => $item->getVatRate()->value,
        ], $lines);
    }

    /** @return list<RuleViolation> */
    private function kindViolations(): array
    {
        $violations = [];

        if ($this->documentedKind() === InvoiceKind::Advance) {
            $order   = $this->getOrderBreakdown()->grossTotal();
            $advance = $this->advanceAmount !== null ? Money::fromDecimal($this->advanceAmount, $this->currency) : null;
            if ($advance === null
                || $advance->isNegative()
                || ($advance->isZero() && $this->kind === InvoiceKind::Advance)
                || $advance->greaterThan($order)) {
                $violations[] = new RuleViolation('invoice.error.advance_amount', 'advanceAmount');
            }
        }

        if ($this->kind === InvoiceKind::Final && $this->settledAdvances->isEmpty()) {
            $violations[] = new RuleViolation('invoice.error.final_without_advances', 'advanceInvoiceIds');
        }

        if ($this->kind === InvoiceKind::Correction) {
            if ($this->correctedInvoice === null || !$this->correctedInvoice->isCorrectable()) {
                $violations[] = new RuleViolation('invoice.error.corrected_invoice');
            }
            if (trim((string) $this->correctionReason) === '') {
                $violations[] = new RuleViolation('invoice.error.correction_reason', 'correctionReason');
            }
            if (!$this->buyer->hasSameTaxIdentity($this->buyerBefore)) {
                $violations[] = new RuleViolation('invoice.error.correction_buyer_tax_id', 'buyerTaxId');
            }
            if (!$this->differsFromPreviousVersion()) {
                $violations[] = new RuleViolation('invoice.error.correction_no_change');
            }
        }

        return $violations;
    }

    private function differsFromPreviousVersion(): bool
    {
        if (!$this->getVatBreakdown()->withoutZeroLines()->isEmpty() || $this->isBuyerCorrected()) {
            return true;
        }

        $before = array_map(static fn (InvoiceItem $item): InvoiceLine => $item->toLine(), $this->getBeforeItems());
        if ($before != $this->getLines()) {
            return true;
        }

        $previous = $this->correctedInvoice?->latestVersion();

        return $previous !== null && (
            $this->saleDate != $previous->saleDate
            || $this->salePeriodStart != $previous->salePeriodStart
            || $this->salePeriodEnd != $previous->salePeriodEnd
            || $this->thirdParties != $previous->thirdParties
            || $this->buyerLocalGovernmentUnit !== $previous->buyerLocalGovernmentUnit
            || $this->buyerVatGroupMember !== $previous->buyerVatGroupMember
            || $this->splitPayment !== $previous->splitPayment
            || $this->cashAccounting !== $previous->cashAccounting
            || $this->selfBilling !== $previous->selfBilling
            || $this->marginScheme !== $previous->marginScheme
            || $this->exemptionBasisType !== $previous->exemptionBasisType
            || $this->exemptionBasis !== $previous->exemptionBasis
        );
    }

    /** @param list<InvoiceItem> $items */
    private function documentedBreakdown(array $items, ?string $advanceAmount): VatBreakdown
    {
        $order = VatBreakdown::calculate($this->taxableLines($items), $this->priceMethod, $this->currency);

        return match ($this->documentedKind()) {
            InvoiceKind::Advance => $advanceAmount !== null ? $order->allocate(Money::fromDecimal($advanceAmount, $this->currency)) : $order,
            InvoiceKind::Final   => $order->subtract($this->getSettledAdvancesBreakdown()),
            default              => $order,
        };
    }

    /** @return list<Invoice> */
    private function effectiveCorrections(): array
    {
        $effective = array_filter(
            $this->getCorrections(),
            static fn (self $correction): bool => $correction->isIssued() && $correction->status !== InvoiceStatus::Cancelled,
        );

        return array_values($effective);
    }

    private function grossInPln(): ?Money
    {
        $gross = $this->getGrossMoney();
        if (!$this->isForeignCurrency()) {
            return $gross;
        }

        $rate = $this->getExchangeRate();

        return $rate !== null ? $gross->convert($rate) : null;
    }

    private function paidMoney(): Money
    {
        return Money::fromDecimal($this->paidAmount, $this->currency);
    }

    /**
     * @param list<InvoiceItem> $items
     * @return list<TaxableLine>
     */
    private function taxableLines(array $items): array
    {
        return array_map(static fn (InvoiceItem $item): TaxableLine => $item->toLine()->taxable(), $items);
    }
}
