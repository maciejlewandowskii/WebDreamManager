<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\IssueInvoice\Stage;

use App\Domain\Invoicing\Application\Draft\BuyerSnapshotFactory;
use App\Domain\Invoicing\Application\Pipeline\IssueInvoice\IssueInvoiceCommand;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Port\SellerProfileProviderInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.issue', attributes: ['priority' => 250])]
final readonly class RefreshPartiesStage implements PipelineHandlerInterface
{
    public function __construct(
        private SellerProfileProviderInterface $sellerProfile,
        private BuyerSnapshotFactory $buyerFactory,
    ) {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof IssueInvoiceCommand);

        $invoice = $payload->invoice;
        if ($invoice->getKind() === InvoiceKind::Correction) {
            if ($invoice->getSeller()->getTaxId() === null) {
                $invoice->refreshParties($this->sellerProfile->seller(), $invoice->getBuyer());
            }

            return $payload;
        }

        $buyer = $invoice->getBuyer()->isEmpty() ? $this->buyerFactory->fromCustomer($invoice->getCustomer()) : $invoice->getBuyer();
        $invoice->refreshParties($this->sellerProfile->seller(), $buyer);

        return $payload;
    }
}
