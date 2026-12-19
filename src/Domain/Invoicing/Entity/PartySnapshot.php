<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\PolishVatRules;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
final class PartySnapshot
{
    public function __construct(
        #[ORM\Column(type: 'string', length: 255, nullable: true)]
        private ?string $name = null,
        #[ORM\Column(type: 'string', length: 20, nullable: true, enumType: BuyerIdType::class)]
        private ?BuyerIdType $idType = null,
        #[ORM\Column(type: 'string', length: 50, nullable: true)]
        private ?string $taxId = null,
        #[ORM\Column(type: 'string', length: 2, nullable: true)]
        private ?string $countryCode = null,
        #[ORM\Column(type: 'string', length: 500, nullable: true)]
        private ?string $street = null,
        #[ORM\Column(type: 'string', length: 20, nullable: true)]
        private ?string $postalCode = null,
        #[ORM\Column(type: 'string', length: 100, nullable: true)]
        private ?string $city = null,
        #[ORM\Column(type: 'string', length: 180, nullable: true)]
        private ?string $email = null,
    ) {
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getIdType(): BuyerIdType
    {
        return $this->idType ?? ($this->taxId !== null && $this->taxId !== '' ? BuyerIdType::Nip : BuyerIdType::None);
    }

    public function getTaxId(): ?string
    {
        return $this->taxId;
    }

    public function getDisplayTaxId(): ?string
    {
        if ($this->taxId === null || $this->taxId === '') {
            return null;
        }

        $prefix = $this->countryCode !== null ? PolishVatRules::euVatPrefix($this->countryCode) : null;
        if ($this->getIdType() === BuyerIdType::EuVat && $prefix !== null && !str_starts_with(strtoupper($this->taxId), $prefix)) {
            return $prefix . $this->taxId;
        }

        return $this->taxId;
    }

    public function getCountryCode(): ?string
    {
        return $this->countryCode;
    }

    public function getStreet(): ?string
    {
        return $this->street;
    }

    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getCityLine(): ?string
    {
        $line = trim(($this->postalCode ?? '') . ' ' . ($this->city ?? ''));

        return $line !== '' ? $line : null;
    }

    public function isEmpty(): bool
    {
        return $this->name === null || trim($this->name) === '';
    }

    public function hasSameTaxIdentity(self $other): bool
    {
        return $this->getIdType() === $other->getIdType() && $this->getDisplayTaxId() === $other->getDisplayTaxId();
    }

    public function equals(self $other): bool
    {
        return $this->hasSameTaxIdentity($other)
            && $this->name === $other->name
            && $this->countryCode === $other->countryCode
            && $this->street === $other->street
            && $this->postalCode === $other->postalCode
            && $this->city === $other->city;
    }

    public function hasValidTaxId(): bool
    {
        return match ($this->getIdType()) {
            BuyerIdType::Nip     => $this->taxId !== null && TaxIdentifier::isValidNip($this->taxId),
            BuyerIdType::EuVat   => $this->taxId !== null && TaxIdentifier::isValidEuVat($this->taxId, $this->countryCode),
            BuyerIdType::Foreign => $this->taxId !== null && trim($this->taxId) !== '',
            BuyerIdType::None    => true,
        };
    }
}
