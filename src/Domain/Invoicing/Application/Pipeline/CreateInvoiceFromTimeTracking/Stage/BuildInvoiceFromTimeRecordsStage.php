<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CreateInvoiceFromTimeTracking\Stage;

use App\Domain\Invoicing\Application\Draft\InvoiceDraftMapper;
use App\Domain\Invoicing\Application\Draft\InvoiceFormDataFactory;
use App\Domain\Invoicing\Application\Pipeline\CreateInvoiceFromTimeTracking\CreateInvoiceFromTimeTrackingCommand;
use App\Domain\Invoicing\ValueObject\Unit;
use App\Domain\TimeTracking\Repository\TimeRecordRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.from_time_tracking', attributes: ['priority' => 200])]
final readonly class BuildInvoiceFromTimeRecordsStage implements PipelineHandlerInterface
{
    public function __construct(
        private InvoiceDraftMapper $mapper,
        private TimeRecordRepositoryInterface $timeRecordRepository,
        private InvoiceFormDataFactory $formData,
    ) {}

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof CreateInvoiceFromTimeTrackingCommand);

        $project  = $payload->project;
        $customer = $project->getCustomer();

        $data             = $this->formData->blank();
        $data->customerId = $customer->getId();
        $data->projectId  = $project->getId();
        $data->currency   = $customer->getHourlyRateCurrency();

        $records = [];
        foreach ($payload->recordIds as $recordId) {
            $record = $this->timeRecordRepository->findById((string) $recordId);
            if ($record === null || $record->getProject()->getId() !== $project->getId()) {
                continue;
            }

            $data->items[] = [
                'description' => $record->getTitle() . ' (' . $record->getDate()->format('d.m.Y') . ')',
                'quantity'    => $record->getSpentHours(),
                'unit'        => Unit::HOUR,
                'unitPrice'   => $customer->getHourlyRate() ?? '0',
                'taxRate'     => $data->defaultTaxRate,
            ];
            $records[] = $record;
        }

        $dates = array_map(static fn ($record): string => $record->getDate()->format('Y-m-d'), $records);
        if ($dates !== []) {
            $data->saleDate = max($dates);
        }

        $payload->result = $this->mapper->create($data);

        foreach ($records as $record) {
            $record->setInvoiced(true);
        }

        return $payload;
    }
}
