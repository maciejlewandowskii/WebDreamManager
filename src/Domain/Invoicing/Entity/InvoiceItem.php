<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\InvoiceLine;
use App\Domain\Invoicing\ValueObject\LineAmounts;
use App\Domain\Invoicing\ValueObject\VatRate;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'invoice_items')]
class InvoiceItem
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Invoice::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Invoice $invoice;

    #[ORM\Column(type: 'string', length: 500)]
    private string $description;

    #[ORM\Column(type: 'decimal', precision: 14, scale: 4)]
    private string $quantity;

    #[ORM\Column(type: 'string', length: 20, options: ['default' => 'unit'])]
    private string $unit;

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2)]
    private string $unitPrice;

    #[ORM\Column(type: 'decimal', precision: 5, scale: 2, options: ['default' => '0'])]
    private string $discountPercent;

    #[ORM\Column(type: 'string', length: 10, enumType: VatRate::class, options: ['default' => '23'])]
    private VatRate $vatRate;

    #[ORM\Column(type: 'string', length: 10, nullable: true, enumType: GtuCode::class)]
    private ?GtuCode $gtuCode;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $annex15;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $pkwiu;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $cnCode;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $beforeCorrection;

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, options: ['default' => '0'])]
    private string $discountAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, options: ['default' => '0'])]
    private string $netAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, options: ['default' => '0'])]
    private string $vatAmount = '0.00';

    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, options: ['default' => '0'])]
    private string $grossAmount = '0.00';

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    private int $sortOrder;

    public function __construct(Invoice $invoice, InvoiceLine $line, int $sortOrder, bool $beforeCorrection = false)
    {
        $this->invoice          = $invoice;
        $this->description      = $line->description;
        $this->quantity         = $line->quantity;
        $this->unit             = $line->unit;
        $this->unitPrice        = $line->unitPrice;
        $this->discountPercent  = $line->discountPercent;
        $this->vatRate          = $line->vatRate;
        $this->gtuCode          = $line->gtuCode;
        $this->annex15          = $line->annex15;
        $this->pkwiu            = $line->pkwiu;
        $this->cnCode           = $line->cnCode;
        $this->sortOrder        = $sortOrder;
        $this->beforeCorrection = $beforeCorrection;
    }

    public function applyAmounts(LineAmounts $amounts): void
    {
        $this->discountAmount = $amounts->discount->toDecimal();
        $this->netAmount      = $amounts->net->toDecimal();
        $this->vatAmount      = $amounts->vat->toDecimal();
        $this->grossAmount    = $amounts->gross->toDecimal();
    }

    public function toLine(): InvoiceLine
    {
        return new InvoiceLine(
            $this->description,
            $this->quantity,
            $this->unit,
            $this->unitPrice,
            $this->vatRate,
            $this->discountPercent,
            $this->gtuCode,
            $this->annex15,
            $this->pkwiu,
            $this->cnCode,
        );
    }

    public function getId(): string
    {
        return (string) $this->id;
    }

    public function getInvoice(): Invoice
    {
        return $this->invoice;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->invoice->assertDraft();
        $this->description = $description;
    }

    public function getQuantity(): string
    {
        return $this->quantity;
    }

    public function getUnit(): string
    {
        return $this->unit;
    }

    public function getUnitPrice(): string
    {
        return $this->unitPrice;
    }

    public function getDiscountPercent(): string
    {
        return $this->discountPercent;
    }

    public function hasDiscount(): bool
    {
        return (float) $this->discountPercent !== 0.0;
    }

    public function getVatRate(): VatRate
    {
        return $this->vatRate;
    }

    public function getGtuCode(): ?GtuCode
    {
        return $this->gtuCode;
    }

    public function isAnnex15(): bool
    {
        return $this->annex15;
    }

    public function getPkwiu(): ?string
    {
        return $this->pkwiu;
    }

    public function getCnCode(): ?string
    {
        return $this->cnCode;
    }

    public function isBeforeCorrection(): bool
    {
        return $this->beforeCorrection;
    }

    public function getDiscountAmount(): string
    {
        return $this->discountAmount;
    }

    public function getNetAmount(): string
    {
        return $this->netAmount;
    }

    public function getVatAmount(): string
    {
        return $this->vatAmount;
    }

    public function getGrossAmount(): string
    {
        return $this->grossAmount;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}
