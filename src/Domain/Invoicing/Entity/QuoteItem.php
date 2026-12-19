<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\LineAmounts;
use App\Domain\Invoicing\ValueObject\TaxableLine;
use App\Domain\Invoicing\ValueObject\VatRate;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'quote_items')]
class QuoteItem
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Quote::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Quote $quote;

    #[ORM\Column(type: 'string', length: 500)]
    #[Assert\NotBlank]
    private string $description = '';

    #[ORM\Column(type: 'decimal', precision: 14, scale: 4)]
    #[Assert\PositiveOrZero]
    private string $quantity = '1';

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2)]
    #[Assert\PositiveOrZero]
    private string $unitPrice = '0';

    #[ORM\Column(type: 'string', length: 10, enumType: VatRate::class, options: ['default' => '23'])]
    private VatRate $vatRate = VatRate::Rate23;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, options: ['default' => '0'])]
    private string $discountPercent = '0';

    #[ORM\Column(type: 'string', length: 20, options: ['default' => 'h'])]
    private string $unit = 'h';

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $sortOrder = 0;

    public function __construct(Quote $quote)
    {
        $this->quote = $quote;
    }

    public function getId(): string
    {
        return (string) $this->id;
    }

    public function getQuote(): Quote
    {
        return $this->quote;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function setQuantity(string $quantity): void
    {
        $this->quantity = $quantity;
    }

    public function getUnitPrice(): string
    {
        return $this->unitPrice;
    }

    public function setUnitPrice(string $unitPrice): void
    {
        $this->unitPrice = $unitPrice;
    }

    public function getTaxRate(): string
    {
        return $this->vatRate->value;
    }

    public function setTaxRate(string $taxRate): void
    {
        $this->vatRate = VatRate::fromInput($taxRate);
    }

    public function getVatRate(): VatRate
    {
        return $this->vatRate;
    }

    public function getDiscountPercent(): string
    {
        return $this->discountPercent;
    }

    public function setDiscountPercent(string $discountPercent): void
    {
        $this->discountPercent = $discountPercent;
    }

    public function toTaxableLine(): TaxableLine
    {
        return new TaxableLine($this->quantity, $this->unitPrice, $this->discountPercent, $this->vatRate);
    }

    public function amounts(): LineAmounts
    {
        return $this->toTaxableLine()->amounts($this->quote->getPriceMethod(), $this->quote->getCurrency());
    }

    public function getUnit(): string
    {
        return $this->unit;
    }

    public function setUnit(string $unit): void
    {
        $this->unit = $unit;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
    }

    public function getNetTotal(): string
    {
        return $this->amounts()->net->toDecimal();
    }

    public function getTaxAmount(): string
    {
        return $this->amounts()->vat->toDecimal();
    }

    public function getGrossTotal(): string
    {
        return $this->amounts()->gross->toDecimal();
    }
}
