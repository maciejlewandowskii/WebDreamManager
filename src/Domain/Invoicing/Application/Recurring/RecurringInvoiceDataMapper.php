<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Recurring;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Invoicing\Application\Data\RecurringInvoiceData;
use App\Domain\Invoicing\Entity\BillingTiming;
use App\Domain\Invoicing\Entity\ExemptionBasisType;
use App\Domain\Invoicing\Entity\RecurrenceFrequency;
use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\Entity\RecurringIssueMode;
use App\Domain\Invoicing\ValueObject\VatRate;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use DateTimeImmutable;
use RuntimeException;

final readonly class RecurringInvoiceDataMapper
{
    public function __construct(
        private CustomerRepositoryInterface $customerRepository,
        private ProjectRepositoryInterface $projectRepository,
    ) {}

    public function create(RecurringInvoiceData $data): RecurringInvoice
    {
        $recurringInvoice = new RecurringInvoice($data->name, $this->customer($data), $this->date($data->startDate));
        $this->apply($recurringInvoice, $data);

        return $recurringInvoice;
    }

    public function toData(RecurringInvoice $recurringInvoice): RecurringInvoiceData
    {
        $data                 = new RecurringInvoiceData();
        $data->name           = $recurringInvoice->getName();
        $data->customerId     = $recurringInvoice->getCustomer()->getId();
        $data->projectId      = $recurringInvoice->getProject()?->getId() ?? '';
        $data->currency       = $recurringInvoice->getCurrency();
        $data->defaultTaxRate = $recurringInvoice->getDefaultTaxRate()->value;
        $data->exemptionBasisType = $recurringInvoice->getExemptionBasisType()->value ?? '';
        $data->exemptionBasis     = $recurringInvoice->getExemptionBasis() ?? '';
        $data->notes          = $recurringInvoice->getNotes() ?? '';
        $data->paymentTerms   = $recurringInvoice->getPaymentTerms() ?? '';
        $data->bankAccount    = $recurringInvoice->getBankAccount() ?? '';
        $data->paymentDueDays = (string) $recurringInvoice->getPaymentDueDays();
        $data->frequency      = $recurringInvoice->getFrequency()->value;
        $data->intervalCount  = (string) $recurringInvoice->getIntervalCount();
        $data->dayOfMonth     = (string) ($recurringInvoice->getDayOfMonth() ?? $recurringInvoice->getStartDate()->format('j'));
        $data->startDate      = $recurringInvoice->getStartDate()->format('Y-m-d');
        $data->endDate        = $recurringInvoice->getEndDate()?->format('Y-m-d') ?? '';
        $data->maxOccurrences = (string) ($recurringInvoice->getMaxOccurrences() ?? '');
        $data->billingTiming  = $recurringInvoice->getBillingTiming()->value;
        $data->issueMode      = $recurringInvoice->getIssueMode()->value;
        $data->sendEmail      = $recurringInvoice->isSendEmail();
        $data->locale         = $recurringInvoice->getLocale();
        $data->items          = $recurringInvoice->getItems();

        return $data;
    }

    public function apply(RecurringInvoice $recurringInvoice, RecurringInvoiceData $data): void
    {
        $frequency = RecurrenceFrequency::from($data->frequency);
        $issueMode = RecurringIssueMode::from($data->issueMode);

        $recurringInvoice->setName(trim($data->name));
        $recurringInvoice->setCustomer($this->customer($data));
        $recurringInvoice->setProject($data->projectId !== '' ? $this->projectRepository->findById($data->projectId) : null);
        $recurringInvoice->setCurrency($data->currency);
        $recurringInvoice->setDefaultTaxRate(VatRate::fromInput($data->defaultTaxRate));
        $recurringInvoice->setExemption(
            ExemptionBasisType::tryFrom($data->exemptionBasisType),
            trim($data->exemptionBasis) !== '' ? trim($data->exemptionBasis) : null,
        );
        $recurringInvoice->setNotes($data->notes !== '' ? $data->notes : null);
        $recurringInvoice->setPaymentTerms($data->paymentTerms !== '' ? $data->paymentTerms : null);
        $recurringInvoice->setBankAccount($data->bankAccount !== '' ? $data->bankAccount : null);
        $recurringInvoice->setPaymentDueDays((int) $data->paymentDueDays);
        $recurringInvoice->setFrequency($frequency);
        $recurringInvoice->setIntervalCount((int) $data->intervalCount);
        $recurringInvoice->setDayOfMonth($frequency === RecurrenceFrequency::Weekly ? null : (int) $data->dayOfMonth);
        $recurringInvoice->setStartDate($this->date($data->startDate));
        $recurringInvoice->setEndDate($data->endDate !== '' ? $this->date($data->endDate) : null);
        $recurringInvoice->setMaxOccurrences($data->maxOccurrences !== '' ? (int) $data->maxOccurrences : null);
        $recurringInvoice->setBillingTiming(BillingTiming::from($data->billingTiming));
        $recurringInvoice->setIssueMode($issueMode);
        $recurringInvoice->setSendEmail($issueMode === RecurringIssueMode::Issue && $data->sendEmail);
        $recurringInvoice->setLocale($data->locale);
        $recurringInvoice->setItems($this->items($data));
    }

    /** @return list<array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string}> */
    private function items(RecurringInvoiceData $data): array
    {
        $items = [];
        foreach ($data->items as $item) {
            $items[] = [
                'description' => trim($item['description']),
                'quantity'    => $item['quantity'],
                'unit'        => $item['unit'],
                'unitPrice'   => $item['unitPrice'],
                'taxRate'     => VatRate::fromInput($item['taxRate'])->value,
            ];
        }

        return $items;
    }

    private function customer(RecurringInvoiceData $data): Customer
    {
        $customer = $this->customerRepository->findById($data->customerId);
        if ($customer === null) {
            throw new RuntimeException('Customer not found.');
        }

        return $customer;
    }

    private function date(string $value): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false) {
            throw new RuntimeException(sprintf('Invalid date "%s".', $value));
        }

        return $date;
    }
}
