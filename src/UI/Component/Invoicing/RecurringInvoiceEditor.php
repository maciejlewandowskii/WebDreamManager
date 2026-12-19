<?php

declare(strict_types=1);

namespace App\UI\Component\Invoicing;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Invoicing\Application\Data\RecurringInvoiceData;
use App\Domain\Invoicing\Application\Draft\DraftPreviewCalculator;
use App\Domain\Invoicing\Application\Pipeline\CreateRecurringInvoice\CreateRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\UpdateRecurringInvoice\UpdateRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Recurring\RecurringInvoiceDataMapper;
use App\Domain\Invoicing\Application\Recurring\RecurringInvoicePlaceholderResolver;
use App\Domain\Invoicing\Application\Recurring\RecurringInvoicePreviewer;
use App\Domain\Invoicing\Entity\BillingTiming;
use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\Entity\ExemptionBasisType;
use App\Domain\Invoicing\Entity\RecurrenceFrequency;
use App\Domain\Invoicing\Entity\RecurringIssueMode;
use App\Domain\Invoicing\Port\InvoicingDefaultsInterface;
use App\Domain\Invoicing\Repository\RecurringInvoiceRepositoryInterface;
use App\Domain\Invoicing\ValueObject\BillingPeriod;
use App\Domain\Invoicing\ValueObject\LineAmounts;
use App\Domain\Invoicing\ValueObject\PriceMethod;
use App\Domain\Invoicing\ValueObject\RecurrenceRule;
use App\Domain\Invoicing\ValueObject\RecurrenceSchedule;
use App\Domain\Invoicing\ValueObject\VatBreakdown;
use App\Domain\Invoicing\ValueObject\VatRate;
use App\Domain\Project\Entity\Project;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use App\UI\Component\DtoValidationTrait;
use DateTimeImmutable;
use InvalidArgumentException;
use Symfony\Component\Clock\ClockInterface;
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
final class RecurringInvoiceEditor
{
    use DefaultActionTrait;
    use DtoValidationTrait;

    private const int PREVIEW_LIMIT = 4;

    #[LiveProp]
    public ?string $recurringInvoiceId = null;

    #[LiveProp(writable: true)]
    public string $name = '';

    #[LiveProp(writable: true, onUpdated: 'updatedCustomerId')]
    public string $customerId = '';

    #[LiveProp(writable: true)]
    public string $projectId = '';

    #[LiveProp(writable: true)]
    public string $currency = '';

    #[LiveProp(writable: true)]
    public string $defaultTaxRate = '';

    #[LiveProp(writable: true)]
    public string $exemptionBasisType = '';

    #[LiveProp(writable: true)]
    public string $exemptionBasis = '';

    #[LiveProp(writable: true)]
    public string $notes = '';

    #[LiveProp(writable: true)]
    public string $paymentTerms = '';

    #[LiveProp(writable: true)]
    public string $bankAccount = '';

    #[LiveProp(writable: true)]
    public string $paymentDueDays = '14';

    #[LiveProp(writable: true)]
    public string $frequency = 'monthly';

    #[LiveProp(writable: true)]
    public string $intervalCount = '1';

    #[LiveProp(writable: true)]
    public string $dayOfMonth = '1';

    #[LiveProp(writable: true)]
    public string $startDate = '';

    #[LiveProp(writable: true)]
    public string $endDate = '';

    #[LiveProp(writable: true)]
    public string $maxOccurrences = '';

    #[LiveProp(writable: true)]
    public string $billingTiming = 'in_advance';

    #[LiveProp(writable: true)]
    public string $issueMode = 'draft';

    #[LiveProp(writable: true)]
    public bool $sendEmail = false;

    #[LiveProp(writable: true)]
    public string $locale = 'pl';

    /** @var array<int, array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string}> */
    #[LiveProp(writable: true)]
    public array $items = [];

    /**
     * @param iterable<PipelineHandlerInterface> $createHandlers
     * @param iterable<PipelineHandlerInterface> $updateHandlers
     */
    public function __construct(
        private readonly RecurringInvoiceRepositoryInterface $repository,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly ProjectRepositoryInterface $projectRepository,
        private readonly RecurringInvoiceDataMapper $mapper,
        private readonly RecurringInvoicePreviewer $previewer,
        private readonly DraftPreviewCalculator $preview,
        private readonly ClockInterface $clock,
        private readonly InvoicingDefaultsInterface $defaults,
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $router,
        private readonly ValidatorInterface $validator,
        private readonly TranslatorInterface $translator,
        #[AutowireIterator('app.recurring_invoice.create')] private readonly iterable $createHandlers,
        #[AutowireIterator('app.recurring_invoice.update')] private readonly iterable $updateHandlers,
    ) {}

    public function mount(?string $recurringInvoiceId = null, string $customerId = '', string $projectId = ''): void
    {
        $recurringInvoice = $recurringInvoiceId !== null ? $this->repository->findById($recurringInvoiceId) : null;
        if ($recurringInvoice !== null) {
            $this->recurringInvoiceId = $recurringInvoice->getId();
            $this->fill($this->mapper->toData($recurringInvoice));

            return;
        }

        $data            = new RecurringInvoiceData();
        $data->startDate = $this->clock->now()->format('Y-m-d');
        $data->currency       = $this->defaults->currency();
        $data->defaultTaxRate = $this->defaults->vatRate()->value;
        $data->locale         = $this->defaults->language() === DocumentLanguage::English ? DocumentLanguage::English->value : $data->locale;
        $data->paymentDueDays = (string) $this->defaults->paymentDays();
        $data->items     = [$this->emptyItem($data->defaultTaxRate)];

        $customer = $customerId !== '' ? $this->customerRepository->findById($customerId) : null;
        if ($customer !== null) {
            $data->customerId = $customer->getId();
            $project          = $projectId !== '' ? $this->projectRepository->findById($projectId) : null;
            $data->projectId  = $project !== null && $project->getCustomer()->getId() === $customer->getId() ? $project->getId() : '';
        }

        $this->fill($data);
    }

    public function updatedCustomerId(): void
    {
        $this->projectId = '';
    }

    #[LiveAction]
    public function addItem(): void
    {
        $this->items[] = $this->emptyItem($this->defaultTaxRate);
    }

    #[LiveAction]
    public function removeItem(#[LiveArg] int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    #[LiveAction]
    public function save(): ?RedirectResponse
    {
        $data = $this->toData();
        if (!$this->validateDto($this->validator, $data)) {
            return null;
        }

        if ($this->recurringInvoiceId !== null) {
            $recurringInvoice = $this->repository->findById($this->recurringInvoiceId);
            if ($recurringInvoice === null) {
                return new RedirectResponse($this->router->generate('app_recurring_invoice_index'));
            }
            new PipelineProcessor($this->updateHandlers)->run(new UpdateRecurringInvoiceCommand($recurringInvoice, $data));
            $id = $recurringInvoice->getId();
        } else {
            $command = new CreateRecurringInvoiceCommand($data);
            new PipelineProcessor($this->createHandlers)->run($command);
            assert($command->result !== null);
            $id = $command->result->getId();
        }

        $session = $this->requestStack->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('success', $this->translator->trans('recurring_invoice.flash.saved'));
        }

        return new RedirectResponse($this->router->generate('app_recurring_invoice_show', ['id' => $id]));
    }

    /** @return list<array{date: DateTimeImmutable, period: BillingPeriod}> */
    public function getUpcomingRuns(): array
    {
        $schedule = $this->buildSchedule();
        $timing   = BillingTiming::tryFrom($this->billingTiming);
        if ($schedule === null || $timing === null) {
            return [];
        }

        $existing = $this->recurringInvoiceId !== null ? $this->repository->findById($this->recurringInvoiceId) : null;

        return $this->previewer->plan(
            $schedule,
            $timing,
            $this->clock->now(),
            $existing?->getOccurrencesCount() ?? 0,
            $existing?->getLastOccurrenceDate(),
            self::PREVIEW_LIMIT,
        );
    }

    public function previewText(string $text): string
    {
        $runs = $this->getUpcomingRuns();
        if ($runs === [] || !in_array($this->locale, RecurringInvoiceData::LOCALES, true)) {
            return $text;
        }

        return $this->previewer->resolve($text, $runs[0]['period'], $runs[0]['date'], $this->locale);
    }

    /** @return list<string> */
    public function getPlaceholders(): array
    {
        return RecurringInvoicePlaceholderResolver::PLACEHOLDERS;
    }

    /** @return RecurrenceFrequency[] */
    public function getFrequencies(): array
    {
        return RecurrenceFrequency::cases();
    }

    /** @return BillingTiming[] */
    public function getBillingTimings(): array
    {
        return BillingTiming::cases();
    }

    /** @return RecurringIssueMode[] */
    public function getIssueModes(): array
    {
        return RecurringIssueMode::cases();
    }

    /** @return list<string> */
    public function getLocales(): array
    {
        return RecurringInvoiceData::LOCALES;
    }

    public function isWeekly(): bool
    {
        return $this->frequency === RecurrenceFrequency::Weekly->value;
    }

    public function isIssuing(): bool
    {
        return $this->issueMode === RecurringIssueMode::Issue->value;
    }

    public function getVatBreakdown(): VatBreakdown
    {
        return $this->preview->breakdown($this->items, PriceMethod::Net->value, $this->currency, $this->defaultTaxRate);
    }

    /** @param array<string, mixed> $item */
    public function lineAmounts(array $item): ?LineAmounts
    {
        return $this->preview->lineAmounts($item, PriceMethod::Net->value, $this->currency, $this->defaultTaxRate);
    }

    /** @return list<VatRate> */
    public function getVatRates(): array
    {
        return VatRate::selectable();
    }

    /** @return list<ExemptionBasisType> */
    public function getExemptionBasisTypes(): array
    {
        return ExemptionBasisType::cases();
    }

    public function hasExemptItems(): bool
    {
        return array_any($this->items, static fn (array $item): bool => $item['taxRate'] === VatRate::Exempt->value);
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

    /** @return Customer[] */
    public function getAvailableCustomers(): array
    {
        return $this->customerRepository->findSelectable($this->customerId);
    }

    /** @return Project[] */
    public function getAvailableProjects(): array
    {
        $customer = $this->customerId !== '' ? $this->customerRepository->findById($this->customerId) : null;

        return $customer !== null ? $this->projectRepository->findByCustomer($customer) : [];
    }

    private function buildSchedule(): ?RecurrenceSchedule
    {
        $frequency = RecurrenceFrequency::tryFrom($this->frequency);
        $start     = DateTimeImmutable::createFromFormat('!Y-m-d', $this->startDate);
        $end       = $this->endDate !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $this->endDate) : null;
        if ($frequency === null || $start === false || $end === false || !ctype_digit($this->intervalCount)) {
            return null;
        }

        $dayOfMonth = null;
        if ($frequency !== RecurrenceFrequency::Weekly) {
            if (!ctype_digit($this->dayOfMonth)) {
                return null;
            }
            $dayOfMonth = (int) $this->dayOfMonth;
        }

        $maxOccurrences = ctype_digit($this->maxOccurrences) ? (int) $this->maxOccurrences : null;

        try {
            return new RecurrenceSchedule(
                new RecurrenceRule($frequency, (int) $this->intervalCount, $start, $dayOfMonth),
                $end,
                $maxOccurrences,
            );
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function fill(RecurringInvoiceData $data): void
    {
        $this->name           = $data->name;
        $this->customerId     = $data->customerId;
        $this->projectId      = $data->projectId;
        $this->currency       = $data->currency;
        $this->defaultTaxRate = $data->defaultTaxRate;
        $this->exemptionBasisType = $data->exemptionBasisType;
        $this->exemptionBasis     = $data->exemptionBasis;
        $this->notes          = $data->notes;
        $this->paymentTerms   = $data->paymentTerms;
        $this->bankAccount    = $data->bankAccount;
        $this->paymentDueDays = $data->paymentDueDays;
        $this->frequency      = $data->frequency;
        $this->intervalCount  = $data->intervalCount;
        $this->dayOfMonth     = $data->dayOfMonth;
        $this->startDate      = $data->startDate;
        $this->endDate        = $data->endDate;
        $this->maxOccurrences = $data->maxOccurrences;
        $this->billingTiming  = $data->billingTiming;
        $this->issueMode      = $data->issueMode;
        $this->sendEmail      = $data->sendEmail;
        $this->locale         = $data->locale;
        $this->items          = $data->items;
    }

    private function toData(): RecurringInvoiceData
    {
        $data                 = new RecurringInvoiceData();
        $data->name           = $this->name;
        $data->customerId     = $this->customerId;
        $data->projectId      = $this->projectId;
        $data->currency       = $this->currency;
        $data->defaultTaxRate = $this->defaultTaxRate;
        $data->exemptionBasisType = $this->exemptionBasisType;
        $data->exemptionBasis     = $this->exemptionBasis;
        $data->notes          = $this->notes;
        $data->paymentTerms   = $this->paymentTerms;
        $data->bankAccount    = $this->bankAccount;
        $data->paymentDueDays = $this->paymentDueDays;
        $data->frequency      = $this->frequency;
        $data->intervalCount  = $this->intervalCount;
        $data->dayOfMonth     = $this->dayOfMonth;
        $data->startDate      = $this->startDate;
        $data->endDate        = $this->endDate;
        $data->maxOccurrences = $this->maxOccurrences;
        $data->billingTiming  = $this->billingTiming;
        $data->issueMode      = $this->issueMode;
        $data->sendEmail      = $this->sendEmail;
        $data->locale         = $this->locale;
        $data->items          = array_values($this->items);

        return $data;
    }

    /** @return array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string} */
    private function emptyItem(string $taxRate): array
    {
        return ['description' => '', 'quantity' => '1', 'unit' => $this->defaults->units()[0], 'unitPrice' => '0', 'taxRate' => $taxRate];
    }
}
