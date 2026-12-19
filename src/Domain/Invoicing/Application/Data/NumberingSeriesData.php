<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Data;

use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\NumberingReset;
use App\Domain\Invoicing\Entity\NumberingSeries;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class NumberingSeriesData
{
    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Length(max: 100)])]
    public string $name = '';

    #[Assert\Sequentially([new Assert\NotBlank(), new Assert\Length(max: 100)])]
    public string $pattern = 'FV/{n}/{MM}/{YYYY}';

    public NumberingReset $reset = NumberingReset::Monthly;

    public ?InvoiceKind $kind = null;

    public bool $isDefault = false;

    public bool $active = true;

    public static function fromEntity(NumberingSeries $series): self
    {
        $data            = new self();
        $data->name      = $series->getName();
        $data->pattern   = $series->getPattern();
        $data->reset     = $series->getReset();
        $data->kind      = $series->getKind();
        $data->isDefault = $series->isDefault();
        $data->active    = $series->isActive();

        return $data;
    }

    #[Assert\Callback]
    public function validatePattern(ExecutionContextInterface $context): void
    {
        foreach (NumberingSeries::patternViolations($this->pattern, $this->reset) as $violation) {
            InvoicingConstraints::addViolation($violation, $context);
        }
    }
}
