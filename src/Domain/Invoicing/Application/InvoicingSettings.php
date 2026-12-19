<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application;

use App\Domain\Invoicing\Application\Data\InvoicingConstraints;
use App\Domain\Invoicing\Entity\DocumentLanguage;
use App\Domain\Invoicing\Port\InvoicingDefaultsInterface;
use App\Domain\Invoicing\ValueObject\PolishVatRules;
use App\Domain\Invoicing\ValueObject\VatRate;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class InvoicingSettings
{
    public const string CURRENCIES       = 'INVOICE_CURRENCIES';
    public const string DEFAULT_CURRENCY = 'INVOICE_DEFAULT_CURRENCY';
    public const string UNITS            = 'INVOICE_UNITS';
    public const string DEFAULT_VAT_RATE = 'INVOICE_DEFAULT_VAT_RATE';
    public const string DEFAULT_LANGUAGE = 'INVOICE_DEFAULT_LANGUAGE';
    public const string PAYMENT_DAYS     = 'INVOICE_PAYMENT_DAYS';

    /** @var array<string, string> */
    public const array DEFAULTS = [
        self::CURRENCIES       => 'PLN, EUR, USD, GBP, CHF, CZK, SEK, NOK, DKK',
        self::DEFAULT_CURRENCY => PolishVatRules::CURRENCY,
        self::UNITS            => 'szt., h, usł., dzień, mies., kpl., kg, m, km, l',
        self::DEFAULT_VAT_RATE => VatRate::Rate23->value,
        self::DEFAULT_LANGUAGE => DocumentLanguage::Polish->value,
        self::PAYMENT_DAYS     => '14',
    ];

    /** @return list<Constraint> */
    public static function constraints(string $key): array
    {
        return match ($key) {
            self::CURRENCIES       => [new Assert\Callback([self::class, 'validateCurrencies'])],
            self::DEFAULT_CURRENCY => [new Assert\Callback([InvoicingConstraints::class, 'currency'])],
            self::UNITS            => [new Assert\Callback([self::class, 'validateUnits'])],
            self::DEFAULT_VAT_RATE => [new Assert\Callback([InvoicingConstraints::class, 'vatRate'])],
            self::DEFAULT_LANGUAGE => [new Assert\Choice(callback: [DocumentLanguage::class, 'values'])],
            self::PAYMENT_DAYS     => [new Assert\Sequentially([
                new Assert\Type('digit'),
                new Assert\Range(min: 0, max: InvoicingDefaultsInterface::MAX_PAYMENT_DAYS),
            ])],
            'COMPANY_NIP'          => [new Assert\Callback([InvoicingConstraints::class, 'nip'])],
            'COMPANY_COUNTRY'      => [new Assert\Callback([InvoicingConstraints::class, 'country'])],
            'COMPANY_BANK_ACCOUNT' => [new Assert\Callback([InvoicingConstraints::class, 'bankAccount'])],
            'COMPANY_BANK_SWIFT'   => [new Assert\Bic(mode: Assert\Bic::VALIDATION_MODE_CASE_INSENSITIVE)],
            default                => [],
        };
    }

    /** @return list<string> */
    public static function choices(string $key): array
    {
        return match ($key) {
            self::DEFAULT_VAT_RATE => array_map(static fn (VatRate $rate): string => $rate->value, VatRate::selectable()),
            self::DEFAULT_LANGUAGE => DocumentLanguage::values(),
            default                => [],
        };
    }

    /** @return list<string> */
    public static function split(string $value): array
    {
        $entries = array_map(trim(...), explode(',', $value));

        return array_values(array_unique(array_filter($entries, static fn (string $entry): bool => $entry !== '')));
    }

    public static function validateCurrencies(mixed $value, ExecutionContextInterface $context): void
    {
        foreach (self::split(is_string($value) ? $value : '') as $currency) {
            InvoicingConstraints::currency($currency, $context);
        }
    }

    public static function validateUnits(mixed $value, ExecutionContextInterface $context): void
    {
        $units = self::split(is_string($value) ? $value : '');
        $context->getValidator()->inContext($context)->validate($units, new Assert\All([new Assert\Length(max: 20)]));
    }
}
