<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\CancelInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\CancelInvoice\CancelInvoiceCommand;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Repository\InvoiceRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.cancel', attributes: ['priority' => 100])]
final readonly class CancelInvoiceStage implements PipelineHandlerInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private InvoiceRepositoryInterface $invoices,
    ) {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof CancelInvoiceCommand);

        if ($this->invoices->isSettledByFinal($payload->invoice)) {
            throw InvoiceRuleViolation::single('invoice.error.advance_settled');
        }

        $payload->invoice->cancel();
        $this->em->flush();

        return $payload;
    }
}
