<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Data;

use App\Domain\Invoicing\Entity\BillingTiming;
use App\Domain\Invoicing\Entity\RecurrenceFrequency;
use App\Domain\Invoicing\Entity\RecurringIssueMode;
use Symfony\Component\Validator\Constraints as Assert;

final class RecurringInvoiceData
{
    public const array LOCALES = ['pl', 'en'];

    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    public string $name = '';

    #[Assert\NotBlank(message: 'Please select a customer.')]
    public string $customerId = '';

    public string $projectId = '';

    #[Assert\NotBlank]
    #[Assert\Length(exactly: 3)]
    public string $currency = 'PLN';

    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('numeric'), new Assert\Range(min: 0, max: 100)])]
    public string $defaultTaxRate = '23';

    public string $notes = '';

    public string $paymentTerms = '';

    #[Assert\Length(max: 200)]
    public string $bankAccount = '';

    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('digit'), new Assert\Range(min: 0, max: 365)])]
    public string $paymentDueDays = '14';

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
    public string $locale = 'pl';

    /** @var array<int, array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string}> */
    #[Assert\Count(min: 1, minMessage: 'Add at least one line item.')]
    #[Assert\All([
        new Assert\Collection(fields: [
            'description' => [new Assert\NotBlank(message: 'Description is required.'), new Assert\Length(max: 500)],
            'quantity'    => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('numeric'), new Assert\PositiveOrZero()]),
            'unit'        => [new Assert\NotBlank(), new Assert\Length(max: 20)],
            'unitPrice'   => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('numeric'), new Assert\PositiveOrZero()]),
            'taxRate'     => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('numeric'), new Assert\Range(min: 0, max: 100)]),
        ]),
    ])]
    public array $items = [];
}
