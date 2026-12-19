<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\IssueInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\IssueInvoice\IssueInvoiceCommand;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Entity\InvoiceStatus;
use App\Domain\Invoicing\Repository\NumberingSeriesRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.issue', attributes: ['priority' => 100])]
final readonly class PersistIssuedInvoiceStage implements PipelineHandlerInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private NumberingSeriesRepositoryInterface $series,
    ) {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof IssueInvoiceCommand);

        $invoice = $payload->invoice;
        $series  = $invoice->getNumberingSeries() ?? $this->series->findDefaultFor($invoice->getKind());
        if ($series === null || !$series->isActive()) {
            throw InvoiceRuleViolation::single('invoice.error.no_numbering_series');
        }

        $this->em->getConnection()->transactional(function () use ($invoice, $series, $payload): void {
            $status = $this->em->getConnection()->fetchOne('SELECT status FROM invoices WHERE id = :id FOR UPDATE', ['id' => $invoice->getId()]);
            if ($status !== InvoiceStatus::Draft->value) {
                throw InvoiceRuleViolation::single('invoice.error.immutable');
            }

            $sequence = $this->series->reserveNext($series, $invoice->getIssuedAt());
            $invoice->issue($series->format($sequence, $invoice->getIssuedAt()), $series, $payload->issuerName);
            $this->em->persist($invoice);
            $this->em->flush();
        });

        return $payload;
    }
}
