<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\Infrastructure\DoctrineRecurringInvoiceRunRepository;
use App\Domain\Invoicing\ValueObject\BillingPeriod;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: DoctrineRecurringInvoiceRunRepository::class)]
#[ORM\Table(name: 'recurring_invoice_runs')]
#[ORM\UniqueConstraint(name: 'uidx_recurring_invoice_runs_occurrence', columns: ['recurring_invoice_id', 'occurrence_date'])]
#[ORM\Index(name: 'idx_recurring_invoice_runs_invoice', columns: ['invoice_id'])]
class RecurringInvoiceRun
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: RecurringInvoice::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private RecurringInvoice $recurringInvoice;

    #[ORM\ManyToOne(targetEntity: Invoice::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Invoice $invoice;

    #[ORM\Column(type: 'date_immutable')]
    private DateTimeImmutable $occurrenceDate;

    #[ORM\Column(type: 'date_immutable')]
    private DateTimeImmutable $periodStart;

    #[ORM\Column(type: 'date_immutable')]
    private DateTimeImmutable $periodEnd;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $deliveredAt = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $deliveryError = null;

    /** @var list<string> */
    #[ORM\Column(type: 'json', options: ['default' => '[]'])]
    private array $issueViolations;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    /** @param list<string> $issueViolations */
    public function __construct(
        RecurringInvoice $recurringInvoice,
        Invoice $invoice,
        DateTimeImmutable $occurrenceDate,
        BillingPeriod $period,
        array $issueViolations = [],
    ) {
        $this->recurringInvoice = $recurringInvoice;
        $this->invoice          = $invoice;
        $this->occurrenceDate   = $occurrenceDate;
        $this->periodStart      = $period->start;
        $this->periodEnd        = $period->end;
        $this->issueViolations  = $issueViolations;
        $this->createdAt        = new DateTimeImmutable();
    }

    public function markDelivered(DateTimeImmutable $at): void
    {
        $this->deliveredAt   = $at;
        $this->deliveryError = null;
    }

    public function markDeliveryFailed(string $reason): void
    {
        $this->deliveryError = mb_substr($reason, 0, 255);
    }

    public function getId(): string
    {
        return (string) $this->id;
    }

    public function getRecurringInvoice(): RecurringInvoice
    {
        return $this->recurringInvoice;
    }

    public function getInvoice(): ?Invoice
    {
        return $this->invoice;
    }

    public function getOccurrenceDate(): DateTimeImmutable
    {
        return $this->occurrenceDate;
    }

    public function getPeriodStart(): DateTimeImmutable
    {
        return $this->periodStart;
    }

    public function getPeriodEnd(): DateTimeImmutable
    {
        return $this->periodEnd;
    }

    public function getDeliveredAt(): ?DateTimeImmutable
    {
        return $this->deliveredAt;
    }

    public function getDeliveryError(): ?string
    {
        return $this->deliveryError;
    }

    /** @return list<string> */
    public function getIssueViolations(): array
    {
        return $this->issueViolations;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
