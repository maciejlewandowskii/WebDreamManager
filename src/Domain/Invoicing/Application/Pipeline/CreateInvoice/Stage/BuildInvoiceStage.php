<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CreateInvoice\Stage;

use App\Domain\Invoicing\Application\Draft\InvoiceDraftMapper;
use App\Domain\Invoicing\Application\Pipeline\CreateInvoice\CreateInvoiceCommand;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.create', attributes: ['priority' => 200])]
final readonly class BuildInvoiceStage implements PipelineHandlerInterface
{
    public function __construct(private InvoiceDraftMapper $mapper)
    {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof CreateInvoiceCommand);

        $payload->result = $this->mapper->create($payload->data);

        return $payload;
    }
}
