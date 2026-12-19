<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use App\Domain\Invoicing\Entity\ExemptionBasisType;

final class PolishVatRules
{
    public const string CURRENCY = 'PLN';
    public const string COUNTRY  = 'PL';

    /** Art. 108a(1a) of the Polish VAT Act: mandatory split payment for Annex 15 goods and services. */
    private const string SPLIT_PAYMENT_THRESHOLD = '15000.00';

    /** VAT number prefixes used in VIES: Greece uses EL and Northern Ireland XI. */
    private const array EU_VAT_PREFIXES = [
        'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'EL', 'ES', 'FI', 'FR', 'HR', 'HU', 'IE',
        'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK', 'XI',
    ];

    public static function splitPaymentThreshold(): Money
    {
        return Money::fromDecimal(self::SPLIT_PAYMENT_THRESHOLD, self::CURRENCY);
    }

    public static function euVatPrefix(string $countryCode): ?string
    {
        $prefix = strtoupper($countryCode) === 'GR' ? 'EL' : strtoupper($countryCode);

        return in_array($prefix, self::EU_VAT_PREFIXES, true) ? $prefix : null;
    }

    /**
     * Art. 106e(1)(19) of the Polish VAT Act: an exempt supply must state the legal basis of the exemption.
     *
     * @param list<VatRate> $rates
     *
     * @return list<RuleViolation>
     */
    public static function exemptionBasisViolations(array $rates, ?ExemptionBasisType $type, ?string $basis): array
    {
        $violations = [];
        $isExempt   = in_array(VatRate::Exempt, $rates, true);
        if ($isExempt && $type === null) {
            $violations[] = new RuleViolation('invoice.error.exemption_basis_type', 'exemptionBasisType');
        }
        if ($isExempt && trim((string) $basis) === '') {
            $violations[] = new RuleViolation('invoice.error.exemption_basis', 'exemptionBasis');
        }

        return $violations;
    }
}
