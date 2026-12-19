<?php

declare(strict_types=1);

namespace App\UI\Twig;

use App\Domain\Invoicing\Application\PolishAmountInWords;
use App\Domain\Invoicing\ValueObject\Money;
use App\Domain\Invoicing\ValueObject\PolishVatRules;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class InvoicingExtension extends AbstractExtension
{
    public function __construct(private readonly PolishAmountInWords $amountInWords)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('amount_in_words', $this->amountInWords(...)),
        ];
    }

    public function amountInWords(string|Money $amount, string $currency = PolishVatRules::CURRENCY): string
    {
        $money = $amount instanceof Money ? $amount : Money::fromDecimal($amount, $currency);

        return $this->amountInWords->format($money);
    }
}
