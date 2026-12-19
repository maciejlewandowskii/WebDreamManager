<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'invoice_numbering_counters')]
class NumberingSeriesCounter
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: NumberingSeries::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private NumberingSeries $series;

    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 10)]
    private string $periodKey;

    #[ORM\Column(type: 'integer')]
    private int $lastNumber;

    public function __construct(NumberingSeries $series, string $periodKey, int $lastNumber)
    {
        $this->series     = $series;
        $this->periodKey  = $periodKey;
        $this->lastNumber = $lastNumber;
    }

    public function getSeries(): NumberingSeries
    {
        return $this->series;
    }

    public function getPeriodKey(): string
    {
        return $this->periodKey;
    }

    public function getLastNumber(): int
    {
        return $this->lastNumber;
    }
}
