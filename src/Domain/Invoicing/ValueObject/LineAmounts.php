<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

final readonly class LineAmounts
{
    public function __construct(
        public Money $value,
        public Money $discount,
        public Money $net,
        public Money $vat,
        public Money $gross,
    ) {
    }
}
