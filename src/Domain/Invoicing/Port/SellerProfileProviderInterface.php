<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Port;

use App\Domain\Invoicing\Entity\PartySnapshot;

interface SellerProfileProviderInterface
{
    public function seller(): PartySnapshot;

    public function defaultBankAccount(): ?string;

    public function defaultBankName(): ?string;

    public function defaultBankSwift(): ?string;

    public function defaultPlaceOfIssue(): ?string;
}
