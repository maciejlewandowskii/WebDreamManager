<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\ValueObject\RuleViolation;
use DomainException;

final class InvoiceRuleViolation extends DomainException
{
    /** @param list<RuleViolation> $violations */
    public function __construct(public readonly array $violations)
    {
        parent::__construct(implode(', ', $this->keys()));
    }

    public static function single(string $key, ?string $field = null): self
    {
        return new self([new RuleViolation($key, $field)]);
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_map(static fn (RuleViolation $violation): string => $violation->key, $this->violations);
    }
}
