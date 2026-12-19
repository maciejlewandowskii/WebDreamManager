<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\UpdateInvoice\Stage;

use App\Domain\Invoicing\Application\Draft\InvoiceDraftMapper;
use App\Domain\Invoicing\Application\Pipeline\UpdateInvoice\UpdateInvoiceCommand;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.update', attributes: ['priority' => 200])]
final readonly class ApplyInvoiceDataStage implements PipelineHandlerInterface
{
    public function __construct(private InvoiceDraftMapper $mapper)
    {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof UpdateInvoiceCommand);

        $this->mapper->apply($payload->invoice, $payload->data);

        return $payload;
    }
}
