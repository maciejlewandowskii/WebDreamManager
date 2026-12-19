<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CreateCorrection\Stage;

use App\Domain\Invoicing\Application\Pipeline\CreateCorrection\CreateCorrectionCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.create_correction', attributes: ['priority' => -200])]
final readonly class LogCreateCorrectionStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof CreateCorrectionCommand);
        assert($payload->result !== null);

        $this->logUserAction(
            "Correction draft created for invoice #{$payload->original->getDisplayNumber()}",
            'invoices',
            ['id' => $payload->result->getId(), 'corrected_invoice_id' => $payload->original->getId()],
        );

        return $payload;
    }
}
