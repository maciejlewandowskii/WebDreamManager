<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Recurring;

use App\Domain\Invoicing\Application\Data\InvoiceFormData;
use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\ValueObject\BillingPeriod;
use DateTimeImmutable;

final readonly class RecurringInvoiceDraftFactory
{
    public function __construct(private RecurringInvoicePlaceholderResolver $placeholders) {}

    public function invoiceData(RecurringInvoice $recurringInvoice, BillingPeriod $period, DateTimeImmutable $issueDate): InvoiceFormData
    {
        $data                 = new InvoiceFormData();
        $data->customerId     = $recurringInvoice->getCustomer()->getId();
        $data->projectId      = $recurringInvoice->getProject()?->getId() ?? '';
        $data->issuedAt       = $issueDate->format('Y-m-d');
        $data->dueAt          = $issueDate->modify(sprintf('+%d days', $recurringInvoice->getPaymentDueDays()))->format('Y-m-d');
        $data->currency       = $recurringInvoice->getCurrency();
        $data->defaultTaxRate = $recurringInvoice->getDefaultTaxRate()->value;
        $data->salePeriodStart = $period->start->format('Y-m-d');
        $data->salePeriodEnd   = $period->end->format('Y-m-d');
        $data->language        = (DocumentLanguage::tryFrom($recurringInvoice->getLocale()) ?? DocumentLanguage::Polish)->value;
        $data->exemptionBasisType = $recurringInvoice->getExemptionBasisType()->value ?? '';
        $data->exemptionBasis     = $recurringInvoice->getExemptionBasis() ?? '';
        $data->notes          = $this->resolve((string) $recurringInvoice->getNotes(), $recurringInvoice, $period, $issueDate);
        $data->paymentTerms   = (string) $recurringInvoice->getPaymentTerms();
        $data->bankAccount    = (string) $recurringInvoice->getBankAccount();
        $data->items          = $this->items($recurringInvoice, $period, $issueDate);

        return $data;
    }

    /** @return list<array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string}> */
    public function items(RecurringInvoice $recurringInvoice, BillingPeriod $period, DateTimeImmutable $issueDate): array
    {
        $items = [];
        foreach ($recurringInvoice->getItems() as $item) {
            $item['description'] = $this->resolve($item['description'], $recurringInvoice, $period, $issueDate);
            $items[]             = $item;
        }

        return $items;
    }

    private function resolve(string $text, RecurringInvoice $recurringInvoice, BillingPeriod $period, DateTimeImmutable $issueDate): string
    {
        return $this->placeholders->resolve($text, $period, $issueDate, $recurringInvoice->getLocale());
    }
}
