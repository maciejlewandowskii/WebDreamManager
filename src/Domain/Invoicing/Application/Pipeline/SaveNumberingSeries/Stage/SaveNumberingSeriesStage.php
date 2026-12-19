<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\SaveNumberingSeries\Stage;

use App\Domain\Invoicing\Application\Pipeline\SaveNumberingSeries\SaveNumberingSeriesCommand;
use App\Domain\Invoicing\Entity\NumberingSeries;
use App\Domain\Invoicing\Repository\NumberingSeriesRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice_series.save', attributes: ['priority' => 100])]
final readonly class SaveNumberingSeriesStage implements PipelineHandlerInterface
{
    public function __construct(private NumberingSeriesRepositoryInterface $repository)
    {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof SaveNumberingSeriesCommand);

        $data = $payload->data;
        if ($payload->series === null) {
            $payload->series = new NumberingSeries($data->name, $data->pattern, $data->reset, $data->kind);
        } else {
            $payload->series->define($data->name, $data->pattern, $data->reset, $data->kind);
        }

        $payload->series->setDefault($data->isDefault);
        $payload->series->setActive($data->active);
        $this->repository->save($payload->series);

        return $payload;
    }
}
