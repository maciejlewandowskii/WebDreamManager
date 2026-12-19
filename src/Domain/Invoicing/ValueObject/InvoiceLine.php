<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use App\Domain\Invoicing\Entity\GtuCode;

final readonly class InvoiceLine
{
    public function __construct(
        public string $description,
        public string $quantity,
        public string $unit,
        public string $unitPrice,
        public VatRate $vatRate,
        public string $discountPercent = '0',
        public ?GtuCode $gtuCode = null,
        public bool $annex15 = false,
        public ?string $pkwiu = null,
        public ?string $cnCode = null,
    ) {
    }

    public function taxable(): TaxableLine
    {
        return new TaxableLine($this->quantity, $this->unitPrice, $this->discountPercent, $this->vatRate);
    }
}
