<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Data;

use App\Domain\Invoicing\Entity\TaxIdentifier;
use App\Domain\Invoicing\ValueObject\BankAccountNumber;
use App\Domain\Invoicing\ValueObject\Money;
use App\Domain\Invoicing\ValueObject\PolishVatRules;
use App\Domain\Invoicing\ValueObject\RuleViolation;
use App\Domain\Invoicing\ValueObject\VatRate;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class InvoicingConstraints
{
    public static function vatRate(mixed $value, ExecutionContextInterface $context): void
    {
        if (!is_string($value) || !VatRate::isSupported($value)) {
            $context->buildViolation('Unsupported VAT rate.')->addViolation();
        }
    }

    public static function currency(mixed $value, ExecutionContextInterface $context): void
    {
        if (!is_string($value) || !Money::supports($value)) {
            $context->buildViolation('Select a valid currency.')->addViolation();
        }
    }

    public static function country(mixed $value, ExecutionContextInterface $context): void
    {
        $code = is_string($value) ? strtoupper(trim($value)) : '';
        if ($code !== '' && !Countries::exists($code) && PolishVatRules::euVatPrefix($code) === null) {
            $context->buildViolation('Use a two-letter ISO country code.')->addViolation();
        }
    }

    public static function nip(mixed $value, ExecutionContextInterface $context): void
    {
        if (is_string($value) && $value !== '' && !TaxIdentifier::isValidNip($value)) {
            $context->buildViolation('Enter a valid NIP.')->addViolation();
        }
    }

    public static function bankAccount(mixed $value, ExecutionContextInterface $context): void
    {
        $account = is_string($value) ? BankAccountNumber::normalize($value) : '';
        $context->getValidator()->inContext($context)->validate($account, new Assert\Iban(message: 'Enter a valid IBAN or a 26-digit account number.'));
    }

    public static function addViolation(RuleViolation $violation, ExecutionContextInterface $context): void
    {
        $context->buildViolation($violation->key)
            ->setTranslationDomain('invoice')
            ->atPath($violation->field ?? '')
            ->addViolation();
    }
}
