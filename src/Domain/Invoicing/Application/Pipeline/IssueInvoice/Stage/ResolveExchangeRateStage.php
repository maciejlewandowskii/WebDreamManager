<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\IssueInvoice\Stage;

use App\Domain\Invoicing\Application\Pipeline\IssueInvoice\IssueInvoiceCommand;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Port\ExchangeRateProviderInterface;
use App\Domain\Invoicing\Port\ExchangeRateUnavailable;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.issue', attributes: ['priority' => 220])]
final readonly class ResolveExchangeRateStage implements PipelineHandlerInterface
{
    public function __construct(private ExchangeRateProviderInterface $rates)
    {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof IssueInvoiceCommand);

        $invoice = $payload->invoice;
        if (!$invoice->isForeignCurrency() || !$invoice->getKind()->isFiscal() || $invoice->getKind() === InvoiceKind::Correction) {
            return $payload;
        }

        try {
            $invoice->applyExchangeRate($this->rates->rateBefore($invoice->getCurrency(), $invoice->taxPointDate()));
        } catch (ExchangeRateUnavailable) {
            throw InvoiceRuleViolation::single('invoice.error.exchange_rate_unavailable');
        }

        return $payload;
    }
}
