<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\ValueObject;

final class BankAccountNumber
{
    public static function normalize(string $value): string
    {
        $trimmed = trim($value);
        $compact = (string) preg_replace('/\s+/', '', $trimmed);

        return preg_match('/^\d{26}$/', $compact) === 1 ? 'PL' . $trimmed : $trimmed;
    }
}
