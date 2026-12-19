<?php

declare(strict_types=1);

namespace App\Tests\Integration\Invoicing;

use App\Domain\Invoicing\Application\Data\RecurringInvoiceData;
use App\Domain\Invoicing\Application\Pipeline\CreateRecurringInvoice\CreateRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Recurring\RecurringInvoiceGenerator;
use App\Domain\Invoicing\Entity\RecurringInvoiceRun;

final class RecurringInvoiceTest extends InvoicingTestCase
{
    public function testDueInvoiceIsIssuedOnce(): void
    {
        $run = $this->generate();

        self::assertTrue($run->getInvoice()?->isIssued());
        self::assertSame([], $run->getIssueViolations());
        self::assertStringNotContainsString('{', $run->getInvoice()->getLineItems()[0]->getDescription());
        self::assertSame(0, self::getContainer()->get(RecurringInvoiceGenerator::class)->generateDue($run->getRecurringInvoice()->getId()));
    }

    public function testInvoiceThatCannotBeIssuedStaysDraftWithTheReason(): void
    {
        $this->setting('COMPANY_NIP', null);
        $run = $this->generate();

        self::assertTrue($run->getInvoice()?->isDraft());
        self::assertSame(['invoice.error.seller_incomplete'], $run->getIssueViolations());
    }

    private function generate(): RecurringInvoiceRun
    {
        $data                     = new RecurringInvoiceData();
        $data->name               = 'Hosting';
        $data->customerId         = $this->customer->getId();
        $data->currency           = 'PLN';
        $data->defaultTaxRate     = '23';
        $data->paymentDueDays     = '14';
        $data->locale             = 'pl';
        $data->startDate          = date('Y-m-d');
        $data->dayOfMonth         = date('j');
        $data->issueMode          = 'issue';
        $data->exemptionBasisType = 'act';
        $data->exemptionBasis     = 'art. 43 ust. 1 pkt 26 ustawy o VAT';
        $data->items              = [
            ['description' => 'Hosting {month}', 'quantity' => '1', 'unit' => 'mies.', 'unitPrice' => '100', 'taxRate' => '23'],
            ['description' => 'Szkolenie', 'quantity' => '1', 'unit' => 'h', 'unitPrice' => '50', 'taxRate' => 'zw'],
        ];

        $command = new CreateRecurringInvoiceCommand($data);
        $this->pipelines->createRecurring($command);
        self::assertNotNull($command->result);
        self::assertSame('173.00', $command->result->getVatBreakdown()->grossTotal()->toDecimal());
        self::assertSame(1, self::getContainer()->get(RecurringInvoiceGenerator::class)->generateDue($command->result->getId()));

        $run = $this->em->getRepository(RecurringInvoiceRun::class)->findOneBy(['recurringInvoice' => $command->result]);
        self::assertNotNull($run);

        return $run;
    }
}
