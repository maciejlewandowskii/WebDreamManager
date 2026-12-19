<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

final readonly class VatBreakdown
{
    /** @var list<VatSummaryLine> */
    private array $lines;

    /** @param list<VatSummaryLine> $lines */
    private function __construct(array $lines, public string $currency)
    {
        usort($lines, static fn (VatSummaryLine $a, VatSummaryLine $b): int => $a->rate->sortIndex() <=> $b->rate->sortIndex());
        $this->lines = $lines;
    }

    public static function empty(string $currency): self
    {
        return new self([], $currency);
    }

    /** @param list<TaxableLine> $lines */
    public static function calculate(array $lines, PriceMethod $method, string $currency): self
    {
        $valuesByRate = [];
        foreach ($lines as $line) {
            $value = $line->amounts($method, $currency)->value;
            $key   = $line->vatRate->value;
            $valuesByRate[$key] = isset($valuesByRate[$key]) ? $valuesByRate[$key]->add($value) : $value;
        }

        $summary = [];
        foreach ($valuesByRate as $rateValue => $value) {
            $rate      = VatRate::from((string) $rateValue);
            $summary[] = $method === PriceMethod::Gross
                ? VatSummaryLine::fromGross($rate, $value)
                : VatSummaryLine::fromNet($rate, $value);
        }

        return new self($summary, $currency);
    }

    /** @param list<array<string, mixed>> $data */
    public static function fromArray(array $data, string $currency): self
    {
        $lines = [];
        foreach ($data as $row) {
            $lines[] = VatSummaryLine::fromArray($row, $currency);
        }

        return new self($lines, $currency);
    }

    /** @return list<VatSummaryLine> */
    public function lines(): array
    {
        return $this->lines;
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function forRate(VatRate $rate): ?VatSummaryLine
    {
        return array_find($this->lines, static fn (VatSummaryLine $line): bool => $line->rate === $rate);
    }

    /** @return list<VatRate> */
    public function rates(): array
    {
        return array_map(static fn (VatSummaryLine $line): VatRate => $line->rate, $this->lines);
    }

    public function add(self $other): self
    {
        return $this->combine($other, static fn (VatSummaryLine $a, VatSummaryLine $b): VatSummaryLine => $a->add($b));
    }

    public function subtract(self $other): self
    {
        return $this->combine($other, static fn (VatSummaryLine $a, VatSummaryLine $b): VatSummaryLine => $a->subtract($b));
    }

    public function allocate(Money $grossTarget): self
    {
        $orderGross = $this->grossTotal();
        if ($orderGross->isZero() || $this->lines === []) {
            return self::empty($this->currency);
        }

        $allocated = [];
        $remaining = $grossTarget;
        $lastIndex = count($this->lines) - 1;
        foreach ($this->lines as $index => $line) {
            $gross = $index === $lastIndex
                ? $remaining
                : $grossTarget->multiply($line->gross->ratioTo($orderGross));
            $remaining   = $remaining->subtract($gross);
            $allocated[] = VatSummaryLine::fromGross($line->rate, $gross);
        }

        return new self($allocated, $this->currency);
    }

    public function withoutZeroLines(): self
    {
        $lines = array_filter($this->lines, static fn (VatSummaryLine $line): bool => !$line->isZero());

        return new self(array_values($lines), $this->currency);
    }

    public function withExchangeRate(?ExchangeRate $rate): self
    {
        if ($rate === null || $this->currency === PolishVatRules::CURRENCY) {
            return $this;
        }

        $lines = array_map(static fn (VatSummaryLine $line): VatSummaryLine => $line->withExchangeRate($rate), $this->lines);

        return new self($lines, $this->currency);
    }

    public function netTotal(): Money
    {
        return $this->sum(static fn (VatSummaryLine $line): Money => $line->net);
    }

    public function vatTotal(): Money
    {
        return $this->sum(static fn (VatSummaryLine $line): Money => $line->vat);
    }

    public function grossTotal(): Money
    {
        return $this->sum(static fn (VatSummaryLine $line): Money => $line->gross);
    }

    public function vatTotalPln(): ?Money
    {
        if ($this->currency === PolishVatRules::CURRENCY) {
            return $this->vatTotal();
        }

        $total = Money::zero(PolishVatRules::CURRENCY);
        foreach ($this->lines as $line) {
            if ($line->vatPln === null) {
                return null;
            }
            $total = $total->add($line->vatPln);
        }

        return $total;
    }

    /** @return list<array{rate: string, net: string, vat: string, gross: string, vatPln: string|null}> */
    public function toArray(): array
    {
        return array_map(static fn (VatSummaryLine $line): array => $line->toArray(), $this->lines);
    }

    /** @param callable(VatSummaryLine): Money $selector */
    private function sum(callable $selector): Money
    {
        $total = Money::zero($this->currency);
        foreach ($this->lines as $line) {
            $total = $total->add($selector($line));
        }

        return $total;
    }

    /** @param callable(VatSummaryLine, VatSummaryLine): VatSummaryLine $operation */
    private function combine(self $other, callable $operation): self
    {
        $result = [];
        foreach ($this->lines as $line) {
            $result[$line->rate->value] = $line;
        }

        foreach ($other->lines as $line) {
            $base = $result[$line->rate->value]
                ?? new VatSummaryLine($line->rate, Money::zero($this->currency), Money::zero($this->currency), Money::zero($this->currency), $this->currency === PolishVatRules::CURRENCY ? null : Money::zero(PolishVatRules::CURRENCY));
            $result[$line->rate->value] = $operation($base, $line);
        }

        return new self(array_values($result), $this->currency);
    }
}
