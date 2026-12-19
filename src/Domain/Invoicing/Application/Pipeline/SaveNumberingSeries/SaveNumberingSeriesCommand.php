<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\SaveNumberingSeries;

use App\Domain\Invoicing\Application\Data\NumberingSeriesData;
use App\Domain\Invoicing\Entity\NumberingSeries;

final class SaveNumberingSeriesCommand
{
    public function __construct(
        public readonly NumberingSeriesData $data,
        public ?NumberingSeries $series = null,
    ) {
    }
}
