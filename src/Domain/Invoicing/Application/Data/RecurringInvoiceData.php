<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Data;

use App\Domain\Invoicing\Entity\BillingTiming;
use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\Entity\ExemptionBasisType;
use App\Domain\Invoicing\Entity\RecurrenceFrequency;
use App\Domain\Invoicing\Entity\RecurringIssueMode;
use App\Domain\Invoicing\Port\InvoicingDefaultsInterface;
use App\Domain\Invoicing\ValueObject\PolishVatRules;
use App\Domain\Invoicing\ValueObject\VatRate;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class RecurringInvoiceData
{
    public const array LOCALES = [DocumentLanguage::Polish->value, DocumentLanguage::English->value];

    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    public string $name = '';

    #[Assert\NotBlank(message: 'Please select a customer.')]
    public string $customerId = '';

    public string $projectId = '';

    #[Assert\Callback([InvoicingConstraints::class, 'currency'])]
    public string $currency = '';

    #[Assert\Callback([InvoicingConstraints::class, 'vatRate'])]
    public string $defaultTaxRate = '';

    #[Assert\Choice(callback: [InvoiceFormData::class, 'exemptionBasisTypeChoices'])]
    public string $exemptionBasisType = '';

    #[Assert\Length(max: 255)]
    public string $exemptionBasis = '';

    public string $notes = '';

    public string $paymentTerms = '';

    #[Assert\Callback([InvoicingConstraints::class, 'bankAccount'])]
    public string $bankAccount = '';

    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('digit'), new Assert\Range(min: 0, max: InvoicingDefaultsInterface::MAX_PAYMENT_DAYS)])]
    public string $paymentDueDays = '';

    #[Assert\Choice(callback: [RecurrenceFrequency::class, 'values'])]
    public string $frequency = 'monthly';

    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('digit'), new Assert\Range(min: 1, max: 24)])]
    public string $intervalCount = '1';

    #[Assert\When(
        expression: 'this.frequency !== "weekly"',
        constraints: [new Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('digit'), new Assert\Range(min: 1, max: 31)])],
    )]
    public string $dayOfMonth = '1';

    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Date()])]
    public string $startDate = '';

    #[Assert\When(
        expression: 'this.endDate !== ""',
        constraints: [new Assert\Sequentially([
            new Assert\Date(),
            new Assert\GreaterThanOrEqual(propertyPath: 'startDate', message: 'End date cannot be before the start date.'),
        ])],
    )]
    public string $endDate = '';

    #[Assert\When(
        expression: 'this.maxOccurrences !== ""',
        constraints: [new Assert\Sequentially([new Assert\Type('digit'), new Assert\Range(min: 1, max: 1000)])],
    )]
    public string $maxOccurrences = '';

    #[Assert\Choice(callback: [BillingTiming::class, 'values'])]
    public string $billingTiming = 'in_advance';

    #[Assert\Choice(callback: [RecurringIssueMode::class, 'values'])]
    public string $issueMode = 'draft';

    public bool $sendEmail = false;

    #[Assert\Choice(choices: self::LOCALES)]
    public string $locale = DocumentLanguage::Polish->value;

    /** @var array<int, array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string}> */
    #[Assert\Count(min: 1, minMessage: 'Add at least one line item.')]
    #[Assert\All([
        new Assert\Collection(fields: [
            'description' => [new Assert\NotBlank(message: 'Description is required.'), new Assert\Length(max: 500)],
            'quantity'    => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Regex(pattern: '/^\d{1,10}(\.\d{1,4})?$/', message: 'Enter a valid quantity with up to 4 decimal places.')]),
            'unit'        => [new Assert\NotBlank(), new Assert\Length(max: 20)],
            'unitPrice'   => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Regex(pattern: '/^\d{1,12}(\.\d{1,2})?$/', message: 'Enter a valid price with up to 2 decimal places.')]),
            'taxRate'     => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Callback([InvoicingConstraints::class, 'vatRate'])]),
        ]),
    ])]
    public array $items = [];

    #[Assert\Callback]
    public function validateExemption(ExecutionContextInterface $context): void
    {
        $rates = array_map(static fn (array $item): ?VatRate => VatRate::tryFrom($item['taxRate']), $this->items);
        $type  = ExemptionBasisType::tryFrom($this->exemptionBasisType);

        foreach (PolishVatRules::exemptionBasisViolations(array_values(array_filter($rates)), $type, $this->exemptionBasis) as $violation) {
            InvoicingConstraints::addViolation($violation, $context);
        }
    }
}
