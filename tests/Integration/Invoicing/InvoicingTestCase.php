<?php

declare(strict_types=1);

namespace App\Tests\Integration\Invoicing;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Invoicing\Application\Data\InvoiceFormData;
use App\Domain\Invoicing\Application\Pipeline\CreateCorrection\CreateCorrectionCommand;
use App\Domain\Invoicing\Application\Pipeline\CreateInvoice\CreateInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\IssueInvoice\IssueInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\UpdateInvoice\UpdateInvoiceCommand;
use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\System\Repository\SystemSettingRepositoryInterface;
use App\Tests\Support\InvoicingPipelines;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class InvoicingTestCase extends KernelTestCase
{
    protected EntityManagerInterface $em;
    protected InvoicingPipelines $pipelines;
    protected Customer $customer;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em        = self::getContainer()->get(EntityManagerInterface::class);
        $this->pipelines = self::getContainer()->get(InvoicingPipelines::class);

        $connection = $this->em->getConnection();
        if (!str_ends_with((string) $connection->getDatabase(), '_test')) {
            self::fail('Integration tests may only run against a database whose name ends with "_test".');
        }
        $connection->beginTransaction();

        foreach ([
            'COMPANY_NAME'        => 'Seller',
            'COMPANY_ADDRESS'     => 'ul. Testowa 1',
            'COMPANY_POSTAL_CODE' => '30-001',
            'COMPANY_CITY'        => 'Kraków',
            'COMPANY_NIP'         => 'PL5252248481',
        ] as $key => $value) {
            $this->setting($key, $value);
        }

        $this->customer = new Customer('Jan');
        $this->customer->setCompany('Gmina X');
        $this->customer->setTaxId('PL 526-104-08-28');
        $this->customer->setCountry('PL');
        $this->customer->setAddress('ul. Prosta 1');
        $this->customer->setPostalCode('00-001');
        $this->customer->setCity('Warszawa');
        $this->em->persist($this->customer);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    protected function setting(string $key, ?string $value): void
    {
        self::getContainer()->get(SystemSettingRepositoryInterface::class)->set($key, $value);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    protected function item(string $unitPrice, string $taxRate = '23', string $quantity = '1', array $overrides = []): array
    {
        return array_merge([
            'description' => 'Usługa', 'quantity' => $quantity, 'unit' => 'szt.', 'unitPrice' => $unitPrice, 'taxRate' => $taxRate,
            'discountPercent' => '0', 'gtuCode' => '', 'annex15' => false, 'pkwiu' => '', 'cnCode' => '',
        ], $overrides);
    }

    /**
     * @param list<array<string, mixed>> $items
     * @param (callable(InvoiceFormData): void)|null $configure
     */
    protected function draft(array $items, InvoiceKind $kind = InvoiceKind::Vat, ?callable $configure = null): Invoice
    {
        $data                 = new InvoiceFormData();
        $data->customerId     = $this->customer->getId();
        $data->kind           = $kind->value;
        $data->issuedAt       = '2026-12-10';
        $data->saleDate       = '2026-12-10';
        $data->dueAt          = '2026-12-24';
        $data->currency       = 'PLN';
        $data->defaultTaxRate = '23';
        $data->language       = 'pl';
        $data->items          = $items;
        if ($configure !== null) {
            $configure($data);
        }

        $command = new CreateInvoiceCommand($data);
        $this->pipelines->create($command);
        self::assertNotNull($command->result);

        return $command->result;
    }

    /** @param callable(InvoiceFormData): void $configure */
    protected function update(Invoice $invoice, callable $configure): Invoice
    {
        $data = InvoiceFormData::fromInvoice($invoice);
        $configure($data);
        $this->pipelines->update(new UpdateInvoiceCommand($invoice, $data));

        return $invoice;
    }

    protected function issue(Invoice $invoice): Invoice
    {
        $this->pipelines->issue(new IssueInvoiceCommand($invoice, 'Tester'));

        return $invoice;
    }

    protected function correction(Invoice $invoice): Invoice
    {
        $command = new CreateCorrectionCommand($invoice);
        $this->pipelines->correct($command);
        self::assertNotNull($command->result);

        return $command->result;
    }

    protected function reload(Invoice $invoice): Invoice
    {
        $this->em->clear();
        $customer = $this->em->find(Customer::class, $this->customer->getId());
        $reloaded = $this->em->find(Invoice::class, $invoice->getId());
        self::assertNotNull($customer);
        self::assertNotNull($reloaded);
        $this->customer = $customer;

        return $reloaded;
    }

    /** @return list<string> */
    protected function violations(callable $action): array
    {
        try {
            $action();
        } catch (InvoiceRuleViolation $violation) {
            return $violation->keys();
        }

        return [];
    }
}
