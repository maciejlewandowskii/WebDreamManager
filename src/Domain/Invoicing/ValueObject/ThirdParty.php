<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

use App\Domain\Invoicing\Entity\TaxIdentifier;
use App\Domain\Invoicing\Entity\ThirdPartyIdType;
use App\Domain\Invoicing\Entity\ThirdPartyRole;

final readonly class ThirdParty
{
    public function __construct(
        public ThirdPartyRole $role,
        public string $name,
        public ThirdPartyIdType $idType = ThirdPartyIdType::None,
        public ?string $taxId = null,
        public ?string $countryCode = null,
        public ?string $street = null,
        public ?string $postalCode = null,
        public ?string $city = null,
        public ?string $share = null,
    ) {
    }

    public function isValid(): bool
    {
        if (trim($this->name) === '' || ($this->role->requiresPolishIdentifier() && !$this->idType->isPolish())) {
            return false;
        }

        return match ($this->idType) {
            ThirdPartyIdType::Nip      => $this->taxId !== null && TaxIdentifier::isValidNip($this->taxId),
            ThirdPartyIdType::Internal => $this->taxId !== null && TaxIdentifier::isValidInternalId($this->taxId),
            ThirdPartyIdType::EuVat    => $this->taxId !== null && TaxIdentifier::isValidEuVat($this->taxId, $this->countryCode),
            ThirdPartyIdType::Foreign  => $this->taxId !== null && $this->taxId !== '',
            ThirdPartyIdType::None     => true,
        };
    }

    public function cityLine(): ?string
    {
        $line = trim(($this->postalCode ?? '') . ' ' . ($this->city ?? ''));

        return $line !== '' ? $line : null;
    }

    /** @return array{role: string, name: string, idType: string, taxId: string|null, countryCode: string|null, street: string|null, postalCode: string|null, city: string|null, share: string|null} */
    public function toArray(): array
    {
        return [
            'role'        => $this->role->value,
            'name'        => $this->name,
            'idType'      => $this->idType->value,
            'taxId'       => $this->taxId,
            'countryCode' => $this->countryCode,
            'street'      => $this->street,
            'postalCode'  => $this->postalCode,
            'city'        => $this->city,
            'share'       => $this->share,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $idType = ThirdPartyIdType::tryFrom(self::text($data, 'idType') ?? '') ?? ThirdPartyIdType::None;
        $taxId  = self::text($data, 'taxId');
        $role   = ThirdPartyRole::tryFrom(self::text($data, 'role') ?? '') ?? ThirdPartyRole::Recipient;
        $share  = self::text($data, 'share');

        $normalizedTaxId = match (true) {
            $taxId === null || $idType === ThirdPartyIdType::None => null,
            $idType === ThirdPartyIdType::Nip                     => TaxIdentifier::normalizeNip($taxId),
            $idType === ThirdPartyIdType::EuVat                   => TaxIdentifier::normalize($taxId),
            default                                               => $taxId,
        };

        return new self(
            $role,
            self::text($data, 'name') ?? '',
            $idType,
            $normalizedTaxId,
            strtoupper(self::text($data, 'countryCode') ?? 'PL'),
            self::text($data, 'street'),
            self::text($data, 'postalCode'),
            self::text($data, 'city'),
            $role === ThirdPartyRole::AdditionalBuyer && $share !== null ? str_replace(',', '.', $share) : null,
        );
    }

    /** @param array<string, mixed> $data */
    private static function text(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;
        $text  = is_scalar($value) ? trim((string) $value) : '';

        return $text !== '' ? $text : null;
    }
}
