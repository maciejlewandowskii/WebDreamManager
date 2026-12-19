<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Data;

use App\Domain\Invoicing\ValueObject\PriceMethod;
use Symfony\Component\Validator\Constraints as Assert;

final class QuoteFormData
{
    #[Assert\NotBlank(message: 'Please select a customer.')]
    public string $customerId = '';

    public string $projectId = '';

    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Date()])]
    public string $issuedAt = '';

    #[Assert\Sequentially([
        new Assert\NotBlank(),
        new Assert\Date(),
        new Assert\GreaterThanOrEqual(propertyPath: 'issuedAt', message: 'Valid-until date cannot be before the issue date.'),
    ])]
    public string $validUntil = '';

    #[Assert\Callback([InvoicingConstraints::class, 'currency'])]
    public string $currency = '';

    #[Assert\Callback([InvoicingConstraints::class, 'vatRate'])]
    public string $defaultTaxRate = '';

    #[Assert\Choice(callback: [PriceMethod::class, 'values'])]
    public string $priceMethod = PriceMethod::Net->value;

    public string $notes = '';

    public string $introText = '';

    /** @var array<int, array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string, discountPercent?: string}> */
    #[Assert\Count(min: 1, minMessage: 'Add at least one line item.')]
    #[Assert\All([
        new Assert\Collection(fields: [
            'description' => [new Assert\NotBlank(message: 'Description is required.'), new Assert\Length(max: 500)],
            'quantity'    => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('numeric'), new Assert\PositiveOrZero()]),
            'unit'        => [new Assert\NotBlank(), new Assert\Length(max: 20)],
            'unitPrice'   => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Type('numeric'), new Assert\PositiveOrZero()]),
            'taxRate'     => new Assert\Sequentially([new Assert\NotBlank(), new Assert\Callback([InvoicingConstraints::class, 'vatRate'])]),
            'discountPercent' => new Assert\Optional([new Assert\Type('numeric'), new Assert\Range(min: 0, max: 100)]),
        ]),
    ])]
    public array $items = [];
}
