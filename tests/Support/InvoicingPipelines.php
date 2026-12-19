<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final readonly class InvoicingPipelines
{
    /**
     * @param iterable<PipelineHandlerInterface> $create
     * @param iterable<PipelineHandlerInterface> $update
     * @param iterable<PipelineHandlerInterface> $issue
     * @param iterable<PipelineHandlerInterface> $cancel
     * @param iterable<PipelineHandlerInterface> $correct
     * @param iterable<PipelineHandlerInterface> $createRecurring
     */
    public function __construct(
        #[AutowireIterator('app.invoice.create')] private iterable $create,
        #[AutowireIterator('app.invoice.update')] private iterable $update,
        #[AutowireIterator('app.invoice.issue')] private iterable $issue,
        #[AutowireIterator('app.invoice.cancel')] private iterable $cancel,
        #[AutowireIterator('app.invoice.create_correction')] private iterable $correct,
        #[AutowireIterator('app.recurring_invoice.create')] private iterable $createRecurring,
    ) {
    }

    public function create(object $command): void
    {
        new PipelineProcessor($this->create)->run($command);
    }

    public function update(object $command): void
    {
        new PipelineProcessor($this->update)->run($command);
    }

    public function issue(object $command): void
    {
        new PipelineProcessor($this->issue)->run($command);
    }

    public function cancel(object $command): void
    {
        new PipelineProcessor($this->cancel)->run($command);
    }

    public function correct(object $command): void
    {
        new PipelineProcessor($this->correct)->run($command);
    }

    public function createRecurring(object $command): void
    {
        new PipelineProcessor($this->createRecurring)->run($command);
    }
}
