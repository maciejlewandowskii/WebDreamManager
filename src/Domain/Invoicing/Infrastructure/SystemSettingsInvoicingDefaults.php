<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Infrastructure;

use App\Domain\Invoicing\Application\InvoicingSettings;
use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\Port\InvoicingDefaultsInterface;
use App\Domain\Invoicing\ValueObject\Unit;
use App\Domain\Invoicing\ValueObject\VatRate;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class SystemSettingsInvoicingDefaults implements InvoicingDefaultsInterface
{
    public function __construct(
        private SystemSettingValues $settings,
        private ValidatorInterface $validator,
    ) {
    }

    public function currency(): string
    {
        return $this->value(InvoicingSettings::DEFAULT_CURRENCY);
    }

    public function currencies(): array
    {
        $currency   = $this->currency();
        $currencies = InvoicingSettings::split($this->value(InvoicingSettings::CURRENCIES));
        $others     = array_filter($currencies, static fn (string $other): bool => $other !== $currency);

        return [$currency, ...array_values($others)];
    }

    public function units(): array
    {
        $units = InvoicingSettings::split($this->value(InvoicingSettings::UNITS));

        return $units !== [] ? $units : [Unit::HOUR];
    }

    public function vatRate(): VatRate
    {
        return VatRate::fromInput($this->value(InvoicingSettings::DEFAULT_VAT_RATE));
    }

    public function language(): DocumentLanguage
    {
        return DocumentLanguage::from($this->value(InvoicingSettings::DEFAULT_LANGUAGE));
    }

    public function paymentDays(): int
    {
        return (int) $this->value(InvoicingSettings::PAYMENT_DAYS);
    }

    private function value(string $key): string
    {
        $value   = $this->settings->get($key);
        $isValid = $value !== null && count($this->validator->validate($value, InvoicingSettings::constraints($key))) === 0;

        return $isValid ? $value : InvoicingSettings::DEFAULTS[$key];
    }
}
