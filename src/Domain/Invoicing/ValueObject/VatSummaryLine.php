<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

final readonly class VatSummaryLine
{
    public function __construct(
        public VatRate $rate,
        public Money $net,
        public Money $vat,
        public Money $gross,
        public ?Money $vatPln = null,
    ) {
    }

    public static function fromNet(VatRate $rate, Money $net): self
    {
        $vat = $net->multiply($rate->fraction());

        return new self($rate, $net, $vat, $net->add($vat));
    }

    public static function fromGross(VatRate $rate, Money $gross): self
    {
        $vat = $gross->multiply($rate->fraction()->dividedBy($rate->fraction()->plus(1)));

        return new self($rate, $gross->subtract($vat), $vat, $gross);
    }

    public function subtract(self $other): self
    {
        return new self(
            $this->rate,
            $this->net->subtract($other->net),
            $this->vat->subtract($other->vat),
            $this->gross->subtract($other->gross),
            $this->vatPln !== null && $other->vatPln !== null ? $this->vatPln->subtract($other->vatPln) : null,
        );
    }

    public function add(self $other): self
    {
        return new self(
            $this->rate,
            $this->net->add($other->net),
            $this->vat->add($other->vat),
            $this->gross->add($other->gross),
            $this->vatPln !== null && $other->vatPln !== null ? $this->vatPln->add($other->vatPln) : null,
        );
    }

    public function negate(): self
    {
        return new self($this->rate, $this->net->negate(), $this->vat->negate(), $this->gross->negate(), $this->vatPln?->negate());
    }

    public function withExchangeRate(ExchangeRate $rate): self
    {
        return new self($this->rate, $this->net, $this->vat, $this->gross, $this->vat->convert($rate));
    }

    public function isZero(): bool
    {
        return $this->net->isZero() && $this->vat->isZero() && $this->gross->isZero();
    }

    /** @return array{rate: string, net: string, vat: string, gross: string, vatPln: string|null} */
    public function toArray(): array
    {
        return [
            'rate'   => $this->rate->value,
            'net'    => $this->net->toDecimal(),
            'vat'    => $this->vat->toDecimal(),
            'gross'  => $this->gross->toDecimal(),
            'vatPln' => $this->vatPln?->toDecimal(),
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, string $currency): self
    {
        $vatPln = isset($data['vatPln']) && is_string($data['vatPln']) ? Money::fromDecimal($data['vatPln'], PolishVatRules::CURRENCY) : null;

        return new self(
            VatRate::fromInput(self::string($data, 'rate')),
            Money::fromDecimal(self::string($data, 'net'), $currency),
            Money::fromDecimal(self::string($data, 'vat'), $currency),
            Money::fromDecimal(self::string($data, 'gross'), $currency),
            $vatPln,
        );
    }

    /** @param array<string, mixed> $data */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? '0';

        return is_scalar($value) ? (string) $value : '0';
    }
}
