<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Infrastructure;

use App\Domain\Invoicing\Entity\BuyerIdType;
use App\Domain\Invoicing\Entity\PartySnapshot;
use App\Domain\Invoicing\Entity\TaxIdentifier;
use App\Domain\Invoicing\Port\SellerProfileProviderInterface;

final readonly class SystemSettingsSellerProfileProvider implements SellerProfileProviderInterface
{
    public function __construct(private SystemSettingValues $settings)
    {
    }

    public function seller(): PartySnapshot
    {
        $nip = $this->settings->get('COMPANY_NIP');

        return new PartySnapshot(
            $this->settings->get('COMPANY_NAME'),
            BuyerIdType::Nip,
            $nip !== null ? TaxIdentifier::normalizeNip($nip) : null,
            strtoupper($this->settings->get('COMPANY_COUNTRY') ?? 'PL'),
            $this->settings->get('COMPANY_ADDRESS'),
            $this->settings->get('COMPANY_POSTAL_CODE'),
            $this->settings->get('COMPANY_CITY'),
            $this->settings->get('COMPANY_EMAIL') ?? $this->settings->get('MAILER_FROM'),
        );
    }

    public function defaultBankAccount(): ?string
    {
        return $this->settings->get('COMPANY_BANK_ACCOUNT');
    }

    public function defaultBankName(): ?string
    {
        return $this->settings->get('COMPANY_BANK_NAME');
    }

    public function defaultBankSwift(): ?string
    {
        return $this->settings->get('COMPANY_BANK_SWIFT');
    }

    public function defaultPlaceOfIssue(): ?string
    {
        return $this->settings->get('INVOICE_PLACE_OF_ISSUE') ?? $this->settings->get('COMPANY_CITY');
    }
}
