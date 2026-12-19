<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use Brick\Math\BigNumber;
use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
use Brick\Money\Money as BrickMoney;
use InvalidArgumentException;
use Symfony\Component\Intl\Currencies;

final readonly class Money
{
    private const int SCALE = 2;

    public string $currency;

    private function __construct(private BrickMoney $value)
    {
        $this->currency = $value->getCurrency()->getCurrencyCode();
    }

    public static function supports(string $currency): bool
    {
        return Currencies::exists($currency) && Currencies::getFractionDigits($currency) <= self::SCALE;
    }

    public static function fromDecimal(string $amount, string $currency): self
    {
        return new self(BrickMoney::of(Decimal::of($amount), strtoupper($currency), roundingMode: RoundingMode::HalfUp));
    }

    public static function zero(string $currency): self
    {
        return new self(BrickMoney::zero(strtoupper($currency)));
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->value->plus($other->value));
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->value->minus($other->value));
    }

    public function negate(): self
    {
        return new self($this->value->negated());
    }

    public function multiply(BigNumber $factor): self
    {
        return new self($this->value->multipliedBy($factor, RoundingMode::HalfUp));
    }

    public function ratioTo(self $total): BigRational
    {
        $this->assertSameCurrency($total);

        return $this->value->getAmount()->toBigRational()->dividedBy($total->value->getAmount());
    }

    public function convert(ExchangeRate $rate): self
    {
        $converted = $this->value->getAmount()->multipliedBy($rate->rate);

        return new self(BrickMoney::of($converted, PolishVatRules::CURRENCY, roundingMode: RoundingMode::HalfUp));
    }

    public function isZero(): bool
    {
        return $this->value->isZero();
    }

    public function isNegative(): bool
    {
        return $this->value->isNegative();
    }

    public function isPositive(): bool
    {
        return $this->value->isPositive();
    }

    public function greaterThan(self $other): bool
    {
        $this->assertSameCurrency($other);

        return $this->value->isGreaterThan($other->value);
    }

    public function greaterThanOrEqual(self $other): bool
    {
        return !$other->greaterThan($this);
    }

    public function equals(self $other): bool
    {
        return $this->value->isSameValueAs($other->value);
    }

    public function toDecimal(): string
    {
        return (string) $this->value->getAmount()->toScale(self::SCALE);
    }

    public function minorUnits(): int
    {
        return $this->value->getMinorAmount()->toInt();
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException(sprintf('Currency mismatch: %s vs %s.', $this->currency, $other->currency));
        }
    }
}
