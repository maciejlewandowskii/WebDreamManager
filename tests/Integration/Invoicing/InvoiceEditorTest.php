<?php

declare(strict_types=1);

namespace App\Tests\Integration\Invoicing;

use App\Domain\Invoicing\Application\InvoicingSettings;
use App\Domain\Invoicing\Entity\Invoice;
use App\UI\Component\Invoicing\InvoiceEditor;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use PHPUnit\Framework\Attributes\DataProvider;

final class InvoiceEditorTest extends InvoicingTestCase
{
    private Session $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = new Session(new MockArraySessionStorage());
        $request       = new Request();
        $request->setSession($this->session);
        self::getContainer()->get(RequestStack::class)->push($request);
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('invalidFields')]
    public function testRuleIsReportedOnItsFieldAndNothingIsSaved(array $fields, string $errorField, string $taxRate = '23'): void
    {
        $editor        = $this->editor();
        $editor->items = [$this->item('100', $taxRate)];
        foreach ($fields as $field => $value) {
            $editor->{$field} = $value;
        }

        self::assertNull($editor->save());
        self::assertNotSame([], $editor->getErrors($errorField), (string) json_encode($editor->validationErrors));
        self::assertSame([], $editor->getErrors('_domain'));
        self::assertSame(0, $this->em->getRepository(Invoice::class)->count(['customer' => $this->customer->getId()]));
    }

    /** @return iterable<string, array{0: array<string, mixed>, 1: string, 2?: string}> */
    public static function invalidFields(): iterable
    {
        yield 'exemption type'     => [['exemptionBasis' => 'art. 43'], 'exemptionBasisType', 'zw'];
        yield 'exemption basis'    => [['exemptionBasisType' => 'act'], 'exemptionBasis', 'zw'];
        yield 'due date'           => [['issuedAt' => '2026-12-10', 'dueAt' => '2026-12-01'], 'dueAt'];
        yield 'sale period'        => [['salePeriodStart' => '2026-12-01'], 'salePeriodEnd'];
        yield 'advance amount'     => [['kind' => 'advance'], 'advanceAmount'];
        yield 'settled advances'   => [['kind' => 'final'], 'advanceInvoiceIds'];
        yield 'buyer tax ID'       => [['buyerTaxId' => '1234567890'], 'buyerTaxId'];
        yield 'EU buyer'           => [[], 'buyerIdType', '0_wdt'];
        yield 'JST recipient'      => [['buyerLocalGovernmentUnit' => true], 'buyerLocalGovernmentUnit'];
        yield 'margin scheme'      => [['marginScheme' => 'tourism'], 'marginScheme'];
        yield 'bank account'       => [['bankAccount' => 'PL00 1111'], 'bankAccount'];
        yield 'SWIFT'              => [['bankSwift' => 'NOPE'], 'bankSwift'];
        yield 'currency'           => [['currency' => 'QQQ'], 'currency'];
        yield 'country'            => [['buyerCountryCode' => 'QQ'], 'buyerCountryCode'];
    }

    public function testIssueSavesValidatesAndIssues(): void
    {
        $editor        = $this->editor();
        $editor->items = [$this->item('100')];

        self::assertNotNull($editor->issue(), (string) json_encode($editor->validationErrors));

        $invoice = $this->em->getRepository(Invoice::class)->findOneBy(['customer' => $this->customer->getId()]);
        self::assertTrue($invoice?->isIssued());
    }

    public function testIssueUsesUnsavedEdits(): void
    {
        $invoice       = $this->draft([$this->item('100')]);
        $editor        = $this->editor($invoice);
        $editor->notes = 'Nowa uwaga';

        self::assertNotNull($editor->issue());
        self::assertSame('Nowa uwaga', $this->reload($invoice)->getNotes());
    }

    public function testProblemOutsideTheFormIsShownOnThePage(): void
    {
        $this->setting('COMPANY_NIP', null);
        $invoice       = $this->draft([$this->item('100')]);
        $editor        = $this->editor($invoice);
        $editor->notes = 'Zapisane';

        self::assertNull($editor->issue());
        self::assertCount(2, $editor->getErrors('_domain'));

        $invoice = $this->reload($invoice);
        self::assertTrue($invoice->isDraft());
        self::assertSame('Zapisane', $invoice->getNotes());
    }

    public function testNewDraftThatCannotBeIssuedIsSavedAndOpened(): void
    {
        $this->setting('COMPANY_NIP', null);
        $editor        = $this->editor();
        $editor->items = [$this->item('100')];

        self::assertNotNull($editor->issue());
        self::assertCount(2, $this->session->getFlashBag()->get('error'));
        self::assertSame(1, $this->em->getRepository(Invoice::class)->count(['customer' => $this->customer->getId()]));
    }

    public function testRejectedUpdateIsNotPersistedByALaterFlush(): void
    {
        $invoice                = $this->draft([$this->item('100')]);
        $editor                 = $this->editor($invoice);
        $editor->notes          = 'Odrzucone';
        $editor->buyerTaxId     = '1234567890';

        self::assertNull($editor->save());
        $this->em->flush();
        self::assertNull($this->reload($invoice)->getNotes());
    }

    public function testNewInvoiceUsesConfiguredDefaults(): void
    {
        $this->setting(InvoicingSettings::DEFAULT_CURRENCY, 'CHF');
        $this->setting(InvoicingSettings::CURRENCIES, 'EUR, CHF');
        $this->setting(InvoicingSettings::UNITS, 'egz., h');
        $this->setting(InvoicingSettings::DEFAULT_VAT_RATE, '8');
        $this->setting(InvoicingSettings::DEFAULT_LANGUAGE, 'pl_en');
        $this->setting(InvoicingSettings::PAYMENT_DAYS, 'abc');

        $editor = $this->editor();

        self::assertSame(['CHF', '8', 'egz.', '14', 'pl_en'], [$editor->currency, $editor->defaultTaxRate, $editor->items[0]['unit'], $editor->paymentDays, $editor->language]);
        self::assertSame(['CHF', 'EUR'], $editor->getCurrencies());
    }

    private function editor(?Invoice $invoice = null): InvoiceEditor
    {
        $editor = self::getContainer()->get(InvoiceEditor::class);
        $editor->mount($invoice?->getId());
        if ($invoice === null) {
            $editor->customerId = $this->customer->getId();
            $editor->updatedCustomerId();
        }

        return $editor;
    }
}
