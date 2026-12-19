<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Invoicing\Infrastructure\DoctrineRecurringInvoiceRepository;
use App\Domain\Invoicing\ValueObject\BillingPeriod;
use App\Domain\Invoicing\ValueObject\PolishVatRules;
use App\Domain\Invoicing\ValueObject\PriceMethod;
use App\Domain\Invoicing\ValueObject\RecurrenceRule;
use App\Domain\Invoicing\ValueObject\RecurrenceSchedule;
use App\Domain\Invoicing\ValueObject\TaxableLine;
use App\Domain\Invoicing\ValueObject\VatBreakdown;
use App\Domain\Invoicing\ValueObject\VatRate;
use App\Domain\Project\Entity\Project;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: DoctrineRecurringInvoiceRepository::class)]
#[ORM\Table(name: 'recurring_invoices')]
#[ORM\Index(name: 'idx_recurring_invoices_due', columns: ['status', 'next_run_date'])]
#[ORM\Index(name: 'idx_recurring_invoices_customer', columns: ['customer_id'])]
#[ORM\Index(name: 'idx_recurring_invoices_project', columns: ['project_id'])]
#[ORM\HasLifecycleCallbacks]
class RecurringInvoice
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private Uuid $id;

    #[ORM\Column(type: 'string', length: 150)]
    private string $name;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Customer $customer;

    #[ORM\ManyToOne(targetEntity: Project::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Project $project = null;

    #[ORM\Column(type: 'string', length: 20, enumType: RecurringInvoiceStatus::class)]
    private RecurringInvoiceStatus $status = RecurringInvoiceStatus::Active;

    #[ORM\Column(type: 'string', length: 3, options: ['default' => 'PLN'])]
    private string $currency = PolishVatRules::CURRENCY;

    #[ORM\Column(type: 'string', length: 10, enumType: VatRate::class, options: ['default' => '23'])]
    private VatRate $defaultTaxRate = VatRate::Rate23;

    #[ORM\Column(type: 'string', length: 20, nullable: true, enumType: ExemptionBasisType::class)]
    private ?ExemptionBasisType $exemptionBasisType = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $exemptionBasis = null;

    /** @var list<array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string}> */
    #[ORM\Column(type: 'json')]
    private array $items = [];

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $paymentTerms = null;

    #[ORM\Column(type: 'string', length: 200, nullable: true)]
    private ?string $bankAccount = null;

    #[ORM\Column(type: 'smallint', options: ['default' => 14])]
    private int $paymentDueDays = 14;

    #[ORM\Column(type: 'string', length: 20, enumType: RecurrenceFrequency::class)]
    private RecurrenceFrequency $frequency = RecurrenceFrequency::Monthly;

    #[ORM\Column(type: 'smallint', options: ['default' => 1])]
    private int $intervalCount = 1;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $dayOfMonth = 1;

    #[ORM\Column(type: 'date_immutable')]
    private DateTimeImmutable $startDate;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $endDate = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $maxOccurrences = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $occurrencesCount = 0;

    #[ORM\Column(type: 'string', length: 20, enumType: BillingTiming::class)]
    private BillingTiming $billingTiming = BillingTiming::InAdvance;

    #[ORM\Column(type: 'string', length: 20, enumType: RecurringIssueMode::class)]
    private RecurringIssueMode $issueMode = RecurringIssueMode::Draft;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $sendEmail = false;

    #[ORM\Column(type: 'string', length: 5, options: ['default' => 'pl'])]
    private string $locale = 'pl';

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $nextRunDate = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?DateTimeImmutable $lastOccurrenceDate = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $lastRunAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    public function __construct(string $name, Customer $customer, DateTimeImmutable $startDate)
    {
        $this->name      = $name;
        $this->customer  = $customer;
        $this->startDate = $startDate->setTime(0, 0);
        $this->createdAt = new DateTimeImmutable();
        $this->updatedAt = new DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new DateTimeImmutable();
    }

    public function schedule(): RecurrenceSchedule
    {
        return new RecurrenceSchedule(
            new RecurrenceRule($this->frequency, $this->intervalCount, $this->startDate, $this->dayOfMonth),
            $this->endDate,
            $this->maxOccurrences,
        );
    }

    public function scheduleSignature(): string
    {
        return implode('|', [
            $this->frequency->value,
            $this->intervalCount,
            $this->dayOfMonth ?? '',
            $this->startDate->format('Y-m-d'),
            $this->endDate?->format('Y-m-d') ?? '',
            $this->maxOccurrences ?? '',
        ]);
    }

    public function reschedule(DateTimeImmutable $today): void
    {
        if ($this->status !== RecurringInvoiceStatus::Active) {
            $this->nextRunDate = null;

            return;
        }

        $this->nextRunDate = $this->schedule()->firstDue($today, $this->occurrencesCount, $this->lastOccurrenceDate);
        if ($this->nextRunDate === null) {
            $this->status = RecurringInvoiceStatus::Ended;
        }
    }

    public function isDueOn(DateTimeImmutable $today): bool
    {
        return $this->status === RecurringInvoiceStatus::Active
            && $this->nextRunDate !== null
            && $this->nextRunDate <= $today;
    }

    public function billingPeriodFor(DateTimeImmutable $occurrence): BillingPeriod
    {
        return $this->schedule()->billingPeriod($occurrence, $this->billingTiming);
    }

    public function recordOccurrence(DateTimeImmutable $occurrence): void
    {
        $this->occurrencesCount++;
        $this->advancePast($occurrence);
    }

    public function skipOccurrence(DateTimeImmutable $occurrence): void
    {
        $this->advancePast($occurrence);
    }

    /** @return list<DateTimeImmutable> */
    public function upcomingOccurrences(int $limit): array
    {
        if ($this->status !== RecurringInvoiceStatus::Active) {
            return [];
        }

        return $this->schedule()->upcoming($this->nextRunDate, $this->occurrencesCount, $limit);
    }

    public function canPause(): bool
    {
        return $this->status === RecurringInvoiceStatus::Active;
    }

    public function canResume(): bool
    {
        return $this->status === RecurringInvoiceStatus::Paused;
    }

    public function canEnd(): bool
    {
        return $this->status !== RecurringInvoiceStatus::Ended;
    }

    public function pause(): void
    {
        if (!$this->canPause()) {
            return;
        }

        $this->status      = RecurringInvoiceStatus::Paused;
        $this->nextRunDate = null;
    }

    public function resume(DateTimeImmutable $today): void
    {
        if (!$this->canResume()) {
            return;
        }

        $this->status = RecurringInvoiceStatus::Active;
        $this->reschedule($today);
    }

    public function end(): void
    {
        $this->status      = RecurringInvoiceStatus::Ended;
        $this->nextRunDate = null;
    }

    public function shouldDeliverByEmail(): bool
    {
        return $this->issueMode === RecurringIssueMode::Issue && $this->sendEmail;
    }

    public function getVatBreakdown(): VatBreakdown
    {
        $lines = array_map(
            static fn (array $item): TaxableLine => new TaxableLine($item['quantity'], $item['unitPrice'], '0', VatRate::fromInput($item['taxRate'])),
            $this->items,
        );

        return VatBreakdown::calculate($lines, PriceMethod::Net, $this->currency);
    }

    private function advancePast(DateTimeImmutable $occurrence): void
    {
        $this->lastRunAt = new DateTimeImmutable();
        if ($this->lastOccurrenceDate === null || $occurrence > $this->lastOccurrenceDate) {
            $this->lastOccurrenceDate = $occurrence;
        }

        $this->nextRunDate = $this->schedule()->following($occurrence, $this->occurrencesCount);
        if ($this->nextRunDate === null) {
            $this->status = RecurringInvoiceStatus::Ended;
        }
    }

    public function getId(): string
    {
        return (string) $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function setCustomer(Customer $customer): void
    {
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

    public function getStatus(): RecurringInvoiceStatus
    {
        return $this->status;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): void
    {
        $this->currency = $currency;
    }

    public function getDefaultTaxRate(): VatRate
    {
        return $this->defaultTaxRate;
    }

    public function setDefaultTaxRate(VatRate $defaultTaxRate): void
    {
        $this->defaultTaxRate = $defaultTaxRate;
    }

    public function getExemptionBasisType(): ?ExemptionBasisType
    {
        return $this->exemptionBasisType;
    }

    public function getExemptionBasis(): ?string
    {
        return $this->exemptionBasis;
    }

    public function setExemption(?ExemptionBasisType $type, ?string $basis): void
    {
        $this->exemptionBasisType = $type;
        $this->exemptionBasis     = $basis;
    }

    /** @return list<array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string}> */
    public function getItems(): array
    {
        return $this->items;
    }

    /** @param list<array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string}> $items */
    public function setItems(array $items): void
    {
        $this->items = $items;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function getPaymentTerms(): ?string
    {
        return $this->paymentTerms;
    }

    public function setPaymentTerms(?string $paymentTerms): void
    {
        $this->paymentTerms = $paymentTerms;
    }

    public function getBankAccount(): ?string
    {
        return $this->bankAccount;
    }

    public function setBankAccount(?string $bankAccount): void
    {
        $this->bankAccount = $bankAccount;
    }

    public function getPaymentDueDays(): int
    {
        return $this->paymentDueDays;
    }

    public function setPaymentDueDays(int $paymentDueDays): void
    {
        $this->paymentDueDays = $paymentDueDays;
    }

    public function getFrequency(): RecurrenceFrequency
    {
        return $this->frequency;
    }

    public function setFrequency(RecurrenceFrequency $frequency): void
    {
        $this->frequency = $frequency;
    }

    public function getIntervalCount(): int
    {
        return $this->intervalCount;
    }

    public function setIntervalCount(int $intervalCount): void
    {
        $this->intervalCount = $intervalCount;
    }

    public function getDayOfMonth(): ?int
    {
        return $this->dayOfMonth;
    }

    public function setDayOfMonth(?int $dayOfMonth): void
    {
        $this->dayOfMonth = $dayOfMonth;
    }

    public function getStartDate(): DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(DateTimeImmutable $startDate): void
    {
        $this->startDate = $startDate->setTime(0, 0);
    }

    public function getEndDate(): ?DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(?DateTimeImmutable $endDate): void
    {
        $this->endDate = $endDate?->setTime(0, 0);
    }

    public function getMaxOccurrences(): ?int
    {
        return $this->maxOccurrences;
    }

    public function setMaxOccurrences(?int $maxOccurrences): void
    {
        $this->maxOccurrences = $maxOccurrences;
    }

    public function getOccurrencesCount(): int
    {
        return $this->occurrencesCount;
    }

    public function getBillingTiming(): BillingTiming
    {
        return $this->billingTiming;
    }

    public function setBillingTiming(BillingTiming $billingTiming): void
    {
        $this->billingTiming = $billingTiming;
    }

    public function getIssueMode(): RecurringIssueMode
    {
        return $this->issueMode;
    }

    public function setIssueMode(RecurringIssueMode $issueMode): void
    {
        $this->issueMode = $issueMode;
    }

    public function isSendEmail(): bool
    {
        return $this->sendEmail;
    }

    public function setSendEmail(bool $sendEmail): void
    {
        $this->sendEmail = $sendEmail;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    public function getNextRunDate(): ?DateTimeImmutable
    {
        return $this->nextRunDate;
    }

    public function getLastOccurrenceDate(): ?DateTimeImmutable
    {
        return $this->lastOccurrenceDate;
    }

    public function getLastRunAt(): ?DateTimeImmutable
    {
        return $this->lastRunAt;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
