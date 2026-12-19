<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\PolishVatRules;

final class TaxIdentifier
{
    private const array NIP_WEIGHTS = [6, 5, 7, 2, 3, 4, 5, 6, 7];

    public static function normalize(string $value): string
    {
        return strtoupper((string) preg_replace('/[\s\-.]/', '', $value));
    }

    public static function normalizeNip(string $value): string
    {
        return (string) preg_replace('/^PL(?=\d{10}$)/', '', self::normalize($value));
    }

    public static function isValidInternalId(string $value): bool
    {
        return preg_match('/^(\d{10})-\d{5}$/', trim($value), $matches) === 1 && self::isValidNip($matches[1]);
    }

    public static function isValidNip(string $value): bool
    {
        $nip = self::normalizeNip($value);

        if (preg_match('/^\d{10}$/', $nip) !== 1) {
            return false;
        }

        $sum = 0;
        foreach (self::NIP_WEIGHTS as $index => $weight) {
            $sum += (int) $nip[$index] * $weight;
        }

        return $sum % 11 === (int) $nip[9];
    }

    public static function isValidEuVat(string $value, ?string $countryCode): bool
    {
        $vat = self::normalize($value);
        if (PolishVatRules::euVatPrefix(substr($vat, 0, 2)) !== null) {
            $vat = substr($vat, 2);
        } elseif ($countryCode === null || PolishVatRules::euVatPrefix($countryCode) === null) {
            return false;
        }

        return preg_match('/^[0-9A-Z+*]{2,12}$/', $vat) === 1;
    }
}
