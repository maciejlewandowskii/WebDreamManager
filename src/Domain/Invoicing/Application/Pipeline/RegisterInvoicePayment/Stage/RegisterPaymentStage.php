<?php

declare(strict_types=1);

namespace App\Domain\Invoicing\Application\Pipeline\RegisterInvoicePayment\Stage;

use App\Domain\Invoicing\Application\Pipeline\RegisterInvoicePayment\RegisterInvoicePaymentCommand;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\ValueObject\Decimal;
use App\Domain\Invoicing\ValueObject\Money;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.invoice.register_payment', attributes: ['priority' => 100])]
final readonly class RegisterPaymentStage implements PipelineHandlerInterface
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof RegisterInvoicePaymentCommand);

        if (!Decimal::isValid($payload->amount)) {
            throw InvoiceRuleViolation::single('invoice.error.payment_amount');
        }

        $payload->invoice->registerPayment(Money::fromDecimal($payload->amount, $payload->invoice->getCurrency()), $payload->paidAt);
        $this->em->flush();

        return $payload;
    }
}
