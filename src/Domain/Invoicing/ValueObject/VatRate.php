<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use Brick\Math\BigRational;

enum VatRate: string
{
    use EnumValues;

    case Rate23               = '23';
    case Rate22               = '22';
    case Rate8                = '8';
    case Rate7                = '7';
    case Rate5                = '5';
    case Rate4                = '4';
    case Rate3                = '3';
    case Zero                 = '0';
    case ZeroIntraCommunity   = '0_wdt';
    case ZeroExport           = '0_ex';
    case Exempt               = 'zw';
    case NotSubject           = 'np';
    case NotSubjectEuServices = 'np_eu';
    case ReverseCharge        = 'oo';
    case Margin               = 'margin';

    public static function fromInput(string $value): self
    {
        $rate = self::tryFrom(strtolower(trim($value)));
        if ($rate !== null) {
            return $rate;
        }

        if (Decimal::isValid($value)) {
            $rate = self::tryFrom((string) Decimal::of($value)->strippedOfTrailingZeros());
            if ($rate !== null) {
                return $rate;
            }
        }

        throw new \InvalidArgumentException(sprintf('Unsupported VAT rate "%s".', $value));
    }

    public static function isSupported(string $value): bool
    {
        try {
            self::fromInput($value);

            return true;
        } catch (\InvalidArgumentException) {
            return false;
        }
    }

    /** @return list<self> */
    public static function selectable(): array
    {
        return [
            self::Rate23, self::Rate8, self::Rate5, self::Zero, self::ZeroIntraCommunity, self::ZeroExport,
            self::Exempt, self::NotSubject, self::NotSubjectEuServices, self::ReverseCharge,
            self::Rate22, self::Rate7, self::Rate4, self::Rate3,
        ];
    }

    public function fraction(): BigRational
    {
        $percent = ctype_digit($this->value) ? (int) $this->value : 0;

        return BigRational::ofFraction($percent, 100);
    }

    public function isPercentage(): bool
    {
        return $this->fraction()->isPositive() || in_array($this, [self::Zero, self::ZeroIntraCommunity, self::ZeroExport], true);
    }

    public function requiresExemptionBasis(): bool
    {
        return $this === self::Exempt;
    }

    public function isReverseCharge(): bool
    {
        return $this === self::ReverseCharge || $this === self::NotSubjectEuServices;
    }

    public function requiresEuVatBuyer(): bool
    {
        return $this === self::ZeroIntraCommunity || $this === self::NotSubjectEuServices;
    }

    public function printCode(): string
    {
        return match ($this) {
            self::ZeroIntraCommunity   => '0% WDT',
            self::ZeroExport           => '0% EX',
            self::Exempt               => 'zw',
            self::NotSubject           => 'np',
            self::NotSubjectEuServices => 'np',
            self::ReverseCharge        => 'oo',
            self::Margin               => 'marża',
            default                    => $this->value . '%',
        };
    }

    public function ksefCode(): ?string
    {
        return match ($this) {
            self::Zero                 => '0 KR',
            self::ZeroIntraCommunity   => '0 WDT',
            self::ZeroExport           => '0 EX',
            self::NotSubject           => 'np I',
            self::NotSubjectEuServices => 'np II',
            self::Margin               => null,
            default                    => $this->value,
        };
    }

    public function labelKey(): string
    {
        return 'invoice.vat_rate.' . $this->value;
    }

    public function sortIndex(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
