<?php

declare(strict_types=1);

namespace App\UI\Component\Invoicing;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Identity\Entity\User;
use App\Domain\Invoicing\Application\Data\InvoiceFormData;
use App\Domain\Invoicing\Application\Draft\BuyerSnapshotFactory;
use App\Domain\Invoicing\Application\Draft\DraftPreviewCalculator;
use App\Domain\Invoicing\Application\Draft\InvoiceFormDataFactory;
use App\Domain\Invoicing\Application\Pipeline\CreateInvoice\CreateInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\IssueInvoice\IssueInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\UpdateInvoice\UpdateInvoiceCommand;
use App\Domain\Invoicing\Entity\BuyerIdType;
use App\Domain\Invoicing\Entity\CorrectionEffect;
use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\Entity\ExemptionBasisType;
use App\Domain\Invoicing\Entity\GtuCode;
use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Entity\MarginScheme;
use App\Domain\Invoicing\Entity\NumberingSeries;
use App\Domain\Invoicing\Entity\PaymentMethod;
use App\Domain\Invoicing\Entity\ThirdPartyIdType;
use App\Domain\Invoicing\Entity\ThirdPartyRole;
use App\Domain\Invoicing\Port\InvoicingDefaultsInterface;
use App\Domain\Invoicing\Repository\InvoiceRepositoryInterface;
use App\Domain\Invoicing\Repository\NumberingSeriesRepositoryInterface;
use App\Domain\Invoicing\ValueObject\Decimal;
use App\Domain\Invoicing\ValueObject\LineAmounts;
use App\Domain\Invoicing\ValueObject\Money;
use App\Domain\Invoicing\ValueObject\PolishVatRules;
use App\Domain\Invoicing\ValueObject\PriceMethod;
use App\Domain\Invoicing\ValueObject\Unit;
use App\Domain\Invoicing\ValueObject\VatBreakdown;
use App\Domain\Invoicing\ValueObject\VatRate;
use App\Domain\Project\Entity\Project;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use App\UI\Component\DtoValidationTrait;
use DateTimeImmutable;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class InvoiceEditor
{
    use DefaultActionTrait;
    use DtoValidationTrait;

    #[LiveProp]
    public ?string $invoiceId = null;

    #[LiveProp]
    public bool $isReadonly = false;

    #[LiveProp(writable: true, onUpdated: 'updatedCustomerId')]
    public string $customerId = '';

    #[LiveProp(writable: true)]
    public string $projectId = '';

    #[LiveProp(writable: true)]
    public string $kind = InvoiceKind::Vat->value;

    #[LiveProp(writable: true)]
    public string $numberingSeriesId = '';

    #[LiveProp(writable: true, onUpdated: 'updatedPaymentDays')]
    public string $issuedAt = '';

    #[LiveProp(writable: true)]
    public string $saleDate = '';

    #[LiveProp(writable: true)]
    public string $salePeriodStart = '';

    #[LiveProp(writable: true)]
    public string $salePeriodEnd = '';

    #[LiveProp(writable: true, onUpdated: 'updatedDueAt')]
    public string $dueAt = '';

    #[LiveProp(writable: true, onUpdated: 'updatedPaymentDays')]
    public string $paymentDays = '';

    #[LiveProp(writable: true)]
    public string $currency = '';

    #[LiveProp(writable: true)]
    public string $priceMethod = PriceMethod::Net->value;

    #[LiveProp(writable: true)]
    public string $defaultTaxRate = '';

    #[LiveProp(writable: true)]
    public string $paymentMethod = PaymentMethod::Transfer->value;

    #[LiveProp(writable: true)]
    public string $notes = '';

    #[LiveProp(writable: true)]
    public string $paymentTerms = '';

    #[LiveProp(writable: true)]
    public string $bankAccount = '';

    #[LiveProp(writable: true)]
    public string $bankName = '';

    #[LiveProp(writable: true)]
    public string $bankSwift = '';

    #[LiveProp(writable: true)]
    public string $placeOfIssue = '';

    #[LiveProp(writable: true)]
    public string $language = '';

    #[LiveProp(writable: true)]
    public bool $splitPayment = false;

    #[LiveProp(writable: true)]
    public bool $cashAccounting = false;

    #[LiveProp(writable: true)]
    public bool $selfBilling = false;

    #[LiveProp(writable: true)]
    public string $marginScheme = '';

    #[LiveProp(writable: true)]
    public string $exemptionBasisType = '';

    #[LiveProp(writable: true)]
    public string $exemptionBasis = '';

    #[LiveProp(writable: true)]
    public string $buyerIdType = '';

    #[LiveProp(writable: true)]
    public string $buyerName = '';

    #[LiveProp(writable: true)]
    public string $buyerTaxId = '';

    #[LiveProp(writable: true)]
    public string $buyerStreet = '';

    #[LiveProp(writable: true)]
    public string $buyerPostalCode = '';

    #[LiveProp(writable: true)]
    public string $buyerCity = '';

    #[LiveProp(writable: true)]
    public string $buyerCountryCode = '';

    #[LiveProp(writable: true)]
    public bool $buyerLocalGovernmentUnit = false;

    #[LiveProp(writable: true)]
    public bool $buyerVatGroupMember = false;

    /** @var array<int, array<string, mixed>> */
    #[LiveProp(writable: true)]
    public array $thirdParties = [];

    #[LiveProp(writable: true)]
    public string $advanceAmount = '';

    /** @var list<string> */
    #[LiveProp(writable: true)]
    public array $advanceInvoiceIds = [];

    #[LiveProp(writable: true)]
    public string $correctionReason = '';

    #[LiveProp(writable: true)]
    public string $correctionEffect = '';

    /** @var array<int, array<string, mixed>> */
    #[LiveProp(writable: true)]
    public array $items = [];

    /**
     * @param iterable<PipelineHandlerInterface> $createHandlers
     * @param iterable<PipelineHandlerInterface> $updateHandlers
     * @param iterable<PipelineHandlerInterface> $issueHandlers
     */
    public function __construct(
        private readonly InvoiceRepositoryInterface $invoiceRepository,
        private readonly NumberingSeriesRepositoryInterface $seriesRepository,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly ProjectRepositoryInterface $projectRepository,
        private readonly InvoicingDefaultsInterface $defaults,
        private readonly InvoiceFormDataFactory $formData,
        private readonly BuyerSnapshotFactory $buyerFactory,
        private readonly DraftPreviewCalculator $preview,
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $router,
        private readonly ValidatorInterface $validator,
        private readonly TranslatorInterface $translator,
        private readonly Security $security,
        #[AutowireIterator('app.invoice.create')] private readonly iterable $createHandlers,
        #[AutowireIterator('app.invoice.update')] private readonly iterable $updateHandlers,
        #[AutowireIterator('app.invoice.issue')] private readonly iterable $issueHandlers,
    ) {
    }

    public function mount(?string $invoiceId = null, ?string $kind = null): void
    {
        $invoice = $invoiceId !== null ? $this->invoiceRepository->findById($invoiceId) : null;
        if ($invoice !== null) {
            $this->invoiceId  = $invoice->getId();
            $this->isReadonly = !$invoice->isDraft();
            $this->fillFrom(InvoiceFormData::fromInvoice($invoice));

            return;
        }

        $this->fillFrom($this->formData->blank(InvoiceKind::tryFrom((string) $kind) ?? InvoiceKind::Vat));
        $this->items = [$this->emptyItem($this->defaults->units()[0], '0')];
    }

    public function updatedPaymentDays(): void
    {
        $issuedAt = DateTimeImmutable::createFromFormat('!Y-m-d', $this->issuedAt);
        if ($issuedAt === false) {
            return;
        }

        if (ctype_digit($this->paymentDays) && (int) $this->paymentDays <= InvoicingDefaultsInterface::MAX_PAYMENT_DAYS) {
            $this->dueAt = $issuedAt->modify(sprintf('+%d days', (int) $this->paymentDays))->format('Y-m-d');
        }
    }

    public function updatedDueAt(): void
    {
        $issuedAt = DateTimeImmutable::createFromFormat('!Y-m-d', $this->issuedAt);
        $dueAt    = DateTimeImmutable::createFromFormat('!Y-m-d', $this->dueAt);

        $this->paymentDays = $issuedAt !== false && $dueAt !== false && $dueAt >= $issuedAt
            ? $issuedAt->diff($dueAt)->format('%a')
            : '';
    }

    public function updatedCustomerId(): void
    {
        $customer = $this->customerId !== '' ? $this->customerRepository->findById($this->customerId) : null;
        if ($customer === null) {
            return;
        }

        $buyer                  = $this->buyerFactory->fromCustomer($customer);
        $this->buyerIdType      = $buyer->getIdType()->value;
        $this->buyerName        = $buyer->getName() ?? '';
        $this->buyerTaxId       = $buyer->getTaxId() ?? '';
        $this->buyerStreet      = $buyer->getStreet() ?? '';
        $this->buyerPostalCode  = $buyer->getPostalCode() ?? '';
        $this->buyerCity        = $buyer->getCity() ?? '';
        $this->buyerCountryCode = $buyer->getCountryCode() ?? '';
        $this->advanceInvoiceIds = [];

        $rate = $customer->getHourlyRate() ?? '0';
        $this->items = array_map(
            static fn (array $item): array => ($item['unit'] ?? '') === Unit::HOUR ? array_merge($item, ['unitPrice' => $rate]) : $item,
            $this->items,
        );
    }

    #[LiveAction]
    public function addItem(): void
    {
        $customer = $this->customerId !== '' ? $this->customerRepository->findById($this->customerId) : null;
        $this->items[] = $this->emptyItem(Unit::HOUR, $customer?->getHourlyRate() ?? '0');
    }

    #[LiveAction]
    public function removeItem(#[LiveArg] int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    #[LiveAction]
    public function addThirdParty(): void
    {
        $role = match (true) {
            $this->buyerLocalGovernmentUnit => ThirdPartyRole::LocalGovernmentRecipient,
            $this->buyerVatGroupMember      => ThirdPartyRole::VatGroupRecipient,
            default                         => ThirdPartyRole::Recipient,
        };

        $this->thirdParties[] = [
            'role'        => $role->value,
            'name'        => '',
            'idType'      => ThirdPartyIdType::Nip->value,
            'taxId'       => '',
            'countryCode' => PolishVatRules::COUNTRY,
            'street'      => '',
            'postalCode'  => '',
            'city'        => '',
            'share'       => '',
        ];
    }

    #[LiveAction]
    public function removeThirdParty(#[LiveArg] int $index): void
    {
        unset($this->thirdParties[$index]);
        $this->thirdParties = array_values($this->thirdParties);
    }

    #[LiveAction]
    public function save(): ?RedirectResponse
    {
        $invoice = $this->isReadonly ? $this->getInvoice() : $this->store();
        if ($invoice === null) {
            return null;
        }

        if (!$this->isReadonly) {
            $this->flash('success', 'invoice.flash.saved');
        }

        return $this->redirectToInvoice($invoice->getId());
    }

    #[LiveAction]
    public function issue(): ?RedirectResponse
    {
        $isNew   = $this->invoiceId === null;
        $invoice = $this->isReadonly ? $this->getInvoice() : $this->store();
        if ($invoice === null) {
            return null;
        }

        $invoiceId = $invoice->getId();
        $user      = $this->security->getUser();

        try {
            new PipelineProcessor($this->issueHandlers)->run(new IssueInvoiceCommand($invoice, $user instanceof User ? $user->getFullName() : null));
        } catch (InvoiceRuleViolation $exception) {
            $this->invoiceRepository->discardChanges();
            if (!$isNew) {
                $this->showViolations($exception);
                array_unshift($this->validationErrors['_domain'], $this->translator->trans('invoice.flash.saved_not_issued', [], 'invoice'));

                return null;
            }

            $this->flash('error', 'invoice.flash.saved_not_issued');
            foreach ($exception->keys() as $key) {
                $this->flash('error', $key);
            }

            return $this->redirectToInvoice($invoiceId);
        }

        $this->flash('success', 'invoice.flash.issued', ['%number%' => $invoice->getDisplayNumber()]);

        return $this->redirectToInvoice($invoiceId);
    }

    public function getInvoice(): ?Invoice
    {
        return $this->invoiceId !== null ? $this->invoiceRepository->findById($this->invoiceId) : null;
    }

    public function isCorrection(): bool
    {
        return $this->kind === InvoiceKind::Correction->value;
    }

    public function getPreview(): VatBreakdown
    {
        $order = $this->preview->breakdown($this->items, $this->priceMethod, $this->currency, $this->defaultTaxRate);
        $invoice = $this->getInvoice();

        if ($this->isCorrection() && $invoice !== null) {
            $after = match ($invoice->documentedKind()) {
                InvoiceKind::Advance => $order->allocate(Money::fromDecimal($this->validAdvanceAmount(), $order->currency)),
                InvoiceKind::Final   => $order->subtract($invoice->getSettledAdvancesBreakdown()),
                default              => $order,
            };

            return $after->subtract($invoice->getBreakdownBeforeCorrection());
        }

        if ($this->kind === InvoiceKind::Final->value) {
            $advances = VatBreakdown::empty($order->currency);
            foreach ($this->getAvailableAdvances() as $advance) {
                if (in_array($advance->getId(), $this->advanceInvoiceIds, true)) {
                    $advances = $advances->add($advance->getBreakdownAsOf(new DateTimeImmutable($this->issuedAt !== '' ? $this->issuedAt : 'today')));
                }
            }

            return $order->subtract($advances);
        }

        return $order;
    }

    public function isAdvanceDocument(): bool
    {
        return $this->kind === InvoiceKind::Advance->value
            || ($this->isCorrection() && $this->getInvoice()?->documentedKind() === InvoiceKind::Advance);
    }

    public function getOrderPreview(): VatBreakdown
    {
        return $this->preview->breakdown($this->items, $this->priceMethod, $this->currency, $this->defaultTaxRate);
    }

    /** @param array<string, mixed> $item */
    public function lineAmounts(array $item): ?LineAmounts
    {
        return $this->preview->lineAmounts($item, $this->priceMethod, $this->currency, $this->defaultTaxRate);
    }

    /** @return Customer[] */
    public function getAvailableCustomers(): array
    {
        return $this->customerRepository->findSelectable($this->customerId);
    }

    /** @return Project[] */
    public function getAvailableProjects(): array
    {
        if ($this->customerId === '') {
            return [];
        }
        $customer = $this->customerRepository->findById($this->customerId);

        return $customer !== null ? $this->projectRepository->findByCustomer($customer) : [];
    }

    /** @return list<NumberingSeries> */
    public function getAvailableSeries(): array
    {
        return $this->seriesRepository->findActiveFor(InvoiceKind::tryFrom($this->kind) ?? InvoiceKind::Vat);
    }

    /** @return list<Invoice> */
    public function getAvailableAdvances(): array
    {
        $customer = $this->customerId !== '' ? $this->customerRepository->findById($this->customerId) : null;
        if ($customer === null || $this->kind !== InvoiceKind::Final->value) {
            return [];
        }

        return $this->invoiceRepository->findSettleableAdvances($customer, strtoupper($this->currency), $this->getInvoice());
    }

    /** @return list<InvoiceKind> */
    public function getKinds(): array
    {
        return InvoiceKind::creatable();
    }

    /** @return list<VatRate> */
    public function getVatRates(): array
    {
        return $this->marginScheme !== '' ? [VatRate::Margin] : VatRate::selectable();
    }

    /** @return list<PriceMethod> */
    public function getPriceMethods(): array
    {
        return PriceMethod::cases();
    }

    /** @return list<PaymentMethod> */
    public function getPaymentMethods(): array
    {
        return PaymentMethod::cases();
    }

    /** @return list<DocumentLanguage> */
    public function getLanguages(): array
    {
        return DocumentLanguage::cases();
    }

    /** @return list<MarginScheme> */
    public function getMarginSchemes(): array
    {
        return MarginScheme::cases();
    }

    /** @return list<ExemptionBasisType> */
    public function getExemptionBasisTypes(): array
    {
        return ExemptionBasisType::cases();
    }

    /** @return list<BuyerIdType> */
    public function getBuyerIdTypes(): array
    {
        return BuyerIdType::cases();
    }

    /** @return list<ThirdPartyRole> */
    public function getThirdPartyRoles(): array
    {
        return ThirdPartyRole::cases();
    }

    /** @return list<ThirdPartyIdType> */
    public function getThirdPartyIdTypes(): array
    {
        return ThirdPartyIdType::cases();
    }

    /** @return list<CorrectionEffect> */
    public function getCorrectionEffects(): array
    {
        return CorrectionEffect::cases();
    }

    /** @return list<GtuCode> */
    public function getGtuCodes(): array
    {
        return GtuCode::cases();
    }

    /** @return list<string> */
    public function getUnits(): array
    {
        return $this->defaults->units();
    }

    /** @return list<string> */
    public function getCurrencies(): array
    {
        return array_values(array_unique([...$this->defaults->currencies(), $this->currency]));
    }

    public function isForeignCurrency(): bool
    {
        return $this->currency !== PolishVatRules::CURRENCY;
    }

    public function getSplitPaymentThreshold(): Money
    {
        return PolishVatRules::splitPaymentThreshold();
    }

    public function hasExemptItems(): bool
    {
        return array_any($this->items, static fn (array $item): bool => ($item['taxRate'] ?? '') === VatRate::Exempt->value);
    }

    public function hasAnnex15Items(): bool
    {
        return array_any($this->items, static fn (array $item): bool => in_array($item['annex15'] ?? false, [true, 1, '1', 'true', 'on'], true));
    }

    private function validAdvanceAmount(): string
    {
        return Decimal::isValid($this->advanceAmount) ? $this->advanceAmount : '0';
    }

    private function store(): ?Invoice
    {
        $data = $this->toFormData();
        if (!$this->validateDto($this->validator, $data)) {
            return null;
        }

        try {
            return $this->persist($data);
        } catch (InvoiceRuleViolation $exception) {
            $this->invoiceRepository->discardChanges();
            $this->showViolations($exception);

            return null;
        }
    }

    private function persist(InvoiceFormData $data): ?Invoice
    {
        if ($this->invoiceId === null) {
            $command = new CreateInvoiceCommand($data);
            new PipelineProcessor($this->createHandlers)->run($command);

            return $command->result;
        }

        $invoice = $this->getInvoice();
        if ($invoice === null) {
            throw InvoiceRuleViolation::single('invoice.error.not_found');
        }

        new PipelineProcessor($this->updateHandlers)->run(new UpdateInvoiceCommand($invoice, $data));

        return $invoice;
    }

    private function showViolations(InvoiceRuleViolation $exception): void
    {
        $this->validationErrors['_domain'] ??= [];
        foreach ($exception->violations as $violation) {
            $this->validationErrors[$violation->field ?? '_domain'][] = $this->translator->trans($violation->key, [], 'invoice');
        }
    }

    /** @param array<string, string> $parameters */
    private function flash(string $type, string $key, array $parameters = []): void
    {
        $session = $this->requestStack->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add($type, $this->translator->trans($key, $parameters, 'invoice'));
        }
    }

    private function redirectToInvoice(string $invoiceId): RedirectResponse
    {
        return new RedirectResponse($this->router->generate('app_invoice_show', ['id' => $invoiceId]));
    }

    private function toFormData(): InvoiceFormData
    {
        $data                     = new InvoiceFormData();
        $data->customerId         = $this->customerId;
        $data->projectId          = $this->projectId;
        $data->kind               = $this->kind;
        $data->numberingSeriesId  = $this->numberingSeriesId;
        $data->issuedAt           = $this->issuedAt;
        $data->saleDate           = $this->saleDate;
        $data->salePeriodStart    = $this->salePeriodStart;
        $data->salePeriodEnd      = $this->salePeriodEnd;
        $data->dueAt              = $this->dueAt;
        $data->currency           = strtoupper($this->currency);
        $data->priceMethod        = $this->priceMethod;
        $data->defaultTaxRate     = $this->defaultTaxRate;
        $data->paymentMethod      = $this->paymentMethod;
        $data->notes              = $this->notes;
        $data->paymentTerms       = $this->paymentTerms;
        $data->bankAccount        = $this->bankAccount;
        $data->bankName           = $this->bankName;
        $data->bankSwift          = $this->bankSwift;
        $data->placeOfIssue       = $this->placeOfIssue;
        $data->language           = $this->language;
        $data->splitPayment       = $this->splitPayment;
        $data->cashAccounting     = $this->cashAccounting;
        $data->selfBilling        = $this->selfBilling;
        $data->marginScheme       = $this->marginScheme;
        $data->exemptionBasisType = $this->exemptionBasisType;
        $data->exemptionBasis     = $this->exemptionBasis;
        $data->buyerIdType        = $this->buyerIdType;
        $data->buyerName          = $this->buyerName;
        $data->buyerTaxId         = $this->buyerTaxId;
        $data->buyerStreet        = $this->buyerStreet;
        $data->buyerPostalCode    = $this->buyerPostalCode;
        $data->buyerCity          = $this->buyerCity;
        $data->buyerCountryCode   = $this->buyerCountryCode;
        $data->advanceAmount      = $this->advanceAmount;
        $data->buyerLocalGovernmentUnit = $this->buyerLocalGovernmentUnit;
        $data->buyerVatGroupMember = $this->buyerVatGroupMember;
        $data->thirdParties = $this->thirdParties;
        $data->advanceInvoiceIds  = $this->advanceInvoiceIds;
        $data->correctionReason   = $this->correctionReason;
        $data->correctionEffect   = $this->correctionEffect;
        $data->items              = array_map(static fn (array $item): array => array_merge($item, [
            'annex15' => in_array($item['annex15'] ?? false, [true, 1, '1', 'true', 'on'], true),
        ]), $this->items);

        return $data;
    }

    private function fillFrom(InvoiceFormData $data): void
    {
        $this->customerId         = $data->customerId;
        $this->projectId          = $data->projectId;
        $this->kind               = $data->kind;
        $this->numberingSeriesId  = $data->numberingSeriesId;
        $this->issuedAt           = $data->issuedAt;
        $this->saleDate           = $data->saleDate;
        $this->salePeriodStart    = $data->salePeriodStart;
        $this->salePeriodEnd      = $data->salePeriodEnd;
        $this->dueAt              = $data->dueAt;
        $this->updatedDueAt();
        $this->currency           = $data->currency;
        $this->priceMethod        = $data->priceMethod;
        $this->defaultTaxRate     = $data->defaultTaxRate;
        $this->paymentMethod      = $data->paymentMethod;
        $this->notes              = $data->notes;
        $this->paymentTerms       = $data->paymentTerms;
        $this->bankAccount        = $data->bankAccount;
        $this->bankName           = $data->bankName;
        $this->bankSwift          = $data->bankSwift;
        $this->placeOfIssue       = $data->placeOfIssue;
        $this->language           = $data->language;
        $this->splitPayment       = $data->splitPayment;
        $this->cashAccounting     = $data->cashAccounting;
        $this->selfBilling        = $data->selfBilling;
        $this->marginScheme       = $data->marginScheme;
        $this->exemptionBasisType = $data->exemptionBasisType;
        $this->exemptionBasis     = $data->exemptionBasis;
        $this->buyerIdType        = $data->buyerIdType;
        $this->buyerName          = $data->buyerName;
        $this->buyerTaxId         = $data->buyerTaxId;
        $this->buyerStreet        = $data->buyerStreet;
        $this->buyerPostalCode    = $data->buyerPostalCode;
        $this->buyerCity          = $data->buyerCity;
        $this->buyerCountryCode   = $data->buyerCountryCode;
        $this->advanceAmount      = $data->advanceAmount;
        $this->buyerLocalGovernmentUnit = $data->buyerLocalGovernmentUnit;
        $this->buyerVatGroupMember = $data->buyerVatGroupMember;
        $this->thirdParties = $data->thirdParties;
        $this->advanceInvoiceIds  = $data->advanceInvoiceIds;
        $this->correctionReason   = $data->correctionReason;
        $this->correctionEffect   = $data->correctionEffect;
        $this->items              = $data->items;
    }

    /** @return array<string, mixed> */
    private function emptyItem(string $unit, string $price): array
    {
        return [
            'description'     => '',
            'quantity'        => '1',
            'unit'            => $unit,
            'unitPrice'       => $price,
            'taxRate'         => $this->defaultTaxRate,
            'discountPercent' => '0',
            'gtuCode'         => '',
            'annex15'         => false,
            'pkwiu'           => '',
            'cnCode'          => '',
        ];
    }
}
