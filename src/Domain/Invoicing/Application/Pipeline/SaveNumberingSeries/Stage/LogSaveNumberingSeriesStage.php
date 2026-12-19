<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\SaveNumberingSeries\Stage;

use App\Domain\Invoicing\Application\Pipeline\SaveNumberingSeries\SaveNumberingSeriesCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice_series.save', attributes: ['priority' => -200])]
final readonly class LogSaveNumberingSeriesStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof SaveNumberingSeriesCommand);
        assert($payload->series !== null);

        $this->logUserAction(
            "Invoice numbering series saved: {$payload->series->getName()}",
            'invoices',
            ['id' => $payload->series->getId(), 'pattern' => $payload->series->getPattern()],
        );

        return $payload;
    }
}
