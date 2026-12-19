<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Draft;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Invoicing\Application\Data\InvoiceFormData;
use App\Domain\Invoicing\Entity\BuyerIdType;
use App\Domain\Invoicing\Entity\PartySnapshot;
use App\Domain\Invoicing\Entity\TaxIdentifier;
use App\Domain\Invoicing\ValueObject\PolishVatRules;

final class BuyerSnapshotFactory
{
    public function fromCustomer(Customer $customer): PartySnapshot
    {
        $taxId   = $customer->getTaxId() !== null ? TaxIdentifier::normalizeNip($customer->getTaxId()) : null;
        $country = $this->countryCode($customer->getCountry(), $taxId);

        return new PartySnapshot(
            $this->text($customer->getCompany() ?? '') ?? $customer->getName(),
            $this->guessIdType($taxId, $country),
            $taxId !== '' ? $taxId : null,
            $country,
            $customer->getAddress(),
            $customer->getPostalCode(),
            $customer->getCity(),
            $customer->getEmail(),
        );
    }

    public function forCorrection(PartySnapshot $before, InvoiceFormData $data): PartySnapshot
    {
        return new PartySnapshot(
            $this->text($data->buyerName),
            $before->getIdType(),
            $before->getTaxId(),
            $this->text($data->buyerCountryCode) !== null ? strtoupper($data->buyerCountryCode) : null,
            $this->text($data->buyerStreet),
            $this->text($data->buyerPostalCode),
            $this->text($data->buyerCity),
            $before->getEmail(),
        );
    }

    public function fromFormData(Customer $customer, InvoiceFormData $data): PartySnapshot
    {
        $defaults = $this->fromCustomer($customer);
        $taxId    = $data->buyerTaxId !== '' ? TaxIdentifier::normalizeNip($data->buyerTaxId) : $defaults->getTaxId();
        $country  = $data->buyerCountryCode !== '' ? strtoupper($data->buyerCountryCode) : $defaults->getCountryCode();
        $idType   = BuyerIdType::tryFrom($data->buyerIdType) ?? $this->guessIdType($taxId, $country);

        return new PartySnapshot(
            $this->text($data->buyerName) ?? $defaults->getName(),
            $idType,
            $idType === BuyerIdType::None ? null : $taxId,
            $country,
            $this->text($data->buyerStreet) ?? $defaults->getStreet(),
            $this->text($data->buyerPostalCode) ?? $defaults->getPostalCode(),
            $this->text($data->buyerCity) ?? $defaults->getCity(),
            $defaults->getEmail(),
        );
    }

    private function guessIdType(?string $taxId, ?string $country): BuyerIdType
    {
        if ($taxId === null || $taxId === '') {
            return BuyerIdType::None;
        }

        if (($country === null || $country === 'PL') && TaxIdentifier::isValidNip($taxId)) {
            return BuyerIdType::Nip;
        }

        if (TaxIdentifier::isValidEuVat($taxId, $country)) {
            return BuyerIdType::EuVat;
        }

        return BuyerIdType::Foreign;
    }

    private function countryCode(?string $country, ?string $taxId): ?string
    {
        if ($country !== null && preg_match('/^[A-Za-z]{2}$/', trim($country)) === 1) {
            return strtoupper(trim($country));
        }

        $prefix = $taxId !== null ? PolishVatRules::euVatPrefix(substr($taxId, 0, 2)) : null;
        if ($prefix !== null) {
            return $prefix === 'EL' ? 'GR' : $prefix;
        }

        return $country === null || trim($country) === '' ? 'PL' : null;
    }

    private function text(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
