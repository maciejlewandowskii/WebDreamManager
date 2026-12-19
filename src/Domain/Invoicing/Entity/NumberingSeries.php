<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use App\Domain\Invoicing\Infrastructure\DoctrineNumberingSeriesRepository;
use DateTimeImmutable;
use DateTimeInterface;
use App\Domain\Invoicing\ValueObject\RuleViolation;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: DoctrineNumberingSeriesRepository::class)]
#[ORM\Table(name: 'invoice_numbering_series')]
class NumberingSeries
{
    private const string COUNTER_PATTERN = '/\{(n+)\}/';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private Uuid $id;

    #[ORM\Column(type: 'string', length: 100)]
    private string $name;

    #[ORM\Column(type: 'string', length: 100)]
    private string $pattern;

    #[ORM\Column(type: 'string', length: 20, enumType: NumberingReset::class)]
    private NumberingReset $reset;

    #[ORM\Column(type: 'string', length: 20, nullable: true, enumType: InvoiceKind::class)]
    private ?InvoiceKind $kind;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isDefault = false;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(string $name, string $pattern, NumberingReset $reset, ?InvoiceKind $kind)
    {
        $this->createdAt = new DateTimeImmutable();
        $this->define($name, $pattern, $reset, $kind);
    }

    public function define(string $name, string $pattern, NumberingReset $reset, ?InvoiceKind $kind): void
    {
        $violations = self::patternViolations($pattern, $reset);
        if ($violations !== []) {
            throw new InvoiceRuleViolation($violations);
        }

        $this->name    = $name;
        $this->pattern = $pattern;
        $this->reset   = $reset;
        $this->kind    = $kind;
    }

    /** @return list<RuleViolation> */
    public static function patternViolations(string $pattern, NumberingReset $reset): array
    {
        $violations = [];
        if (preg_match_all(self::COUNTER_PATTERN, $pattern) !== 1) {
            $violations[] = new RuleViolation('invoice.error.series_counter_token', 'pattern');
        }

        $hasYear  = str_contains($pattern, '{YYYY}') || str_contains($pattern, '{YY}');
        $hasMonth = str_contains($pattern, '{MM}');
        if ($reset !== NumberingReset::Never && !$hasYear) {
            $violations[] = new RuleViolation('invoice.error.series_year_token', 'pattern');
        }
        if ($reset === NumberingReset::Monthly && !$hasMonth) {
            $violations[] = new RuleViolation('invoice.error.series_month_token', 'pattern');
        }

        return $violations;
    }

    public function format(int $sequence, DateTimeInterface $date): string
    {
        $number = (string) preg_replace_callback(
            self::COUNTER_PATTERN,
            static fn (array $matches): string => str_pad((string) $sequence, strlen($matches[1]) > 1 ? strlen($matches[1]) : 1, '0', STR_PAD_LEFT),
            $this->pattern,
        );

        return strtr($number, [
            '{YYYY}' => $date->format('Y'),
            '{YY}'   => $date->format('y'),
            '{MM}'   => $date->format('m'),
        ]);
    }

    public function periodKey(DateTimeImmutable $date): string
    {
        return $this->reset->periodKey($date);
    }

    public function appliesTo(InvoiceKind $kind): bool
    {
        if ($this->kind !== null) {
            return $this->kind === $kind;
        }

        return $kind !== InvoiceKind::Proforma;
    }

    public function getId(): string
    {
        return (string) $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPattern(): string
    {
        return $this->pattern;
    }

    public function getReset(): NumberingReset
    {
        return $this->reset;
    }

    public function getKind(): ?InvoiceKind
    {
        return $this->kind;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setDefault(bool $isDefault): void
    {
        $this->isDefault = $isDefault;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
