<?php

declare(strict_types=1);

namespace App\Infrastructure\External\Stripe;

use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\PaymentStatus;
use App\Domain\Logging\Application\LoggerService;
use App\Domain\Logging\Entity\LogLevel;
use Stripe\PaymentIntent;

final readonly class PaymentIntentVerifier
{
    public function __construct(private LoggerService $logger) {}

    public function statusFor(PaymentIntent $intent, Invoice $invoice): PaymentStatus
    {
        if (($intent->metadata['invoice_id'] ?? null) !== $invoice->getId()) {
            return $this->reject($intent, $invoice, 'it belongs to another invoice');
        }

        if ($intent->status !== PaymentIntent::STATUS_SUCCEEDED) {
            return PaymentStatus::Unpaid;
        }

        $expectedAmount = (int) round($invoice->getGrossTotal() * 100);
        if ($intent->amount_received !== $expectedAmount || $intent->currency !== strtolower($invoice->getCurrency())) {
            return $this->reject($intent, $invoice, 'the received amount does not match the invoice');
        }

        return PaymentStatus::Paid;
    }

    private function reject(PaymentIntent $intent, Invoice $invoice, string $reason): PaymentStatus
    {
        $this->logger->externalService(
            LogLevel::Warning,
            sprintf('Stripe payment not applied to invoice #%s: %s', $invoice->getNumber(), $reason),
            'stripe',
            'integration',
            ['invoice_id' => $invoice->getId(), 'payment_intent' => $intent->id, 'received' => $intent->amount_received, 'currency' => $intent->currency],
        );

        return PaymentStatus::Unknown;
    }
}
