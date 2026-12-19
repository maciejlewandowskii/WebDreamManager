<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CreateCorrection;

use App\Domain\Invoicing\Entity\Invoice;
use App\Infrastructure\Pipeline\PipelineCommandInterface;

final class CreateCorrectionCommand implements PipelineCommandInterface
{
    public ?Invoice $result = null;

    public function __construct(public readonly Invoice $original)
    {
    }

    public function getEntityToSave(): object
    {
        assert($this->result !== null);

        return $this->result;
    }
}
