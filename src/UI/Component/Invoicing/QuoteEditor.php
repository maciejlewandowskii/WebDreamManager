<?php

declare(strict_types=1);

namespace App\UI\Component\Invoicing;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Invoicing\Application\Data\QuoteFormData;
use App\Domain\Invoicing\Application\Draft\DraftPreviewCalculator;
use App\Domain\Invoicing\Application\Pipeline\CreateQuote\CreateQuoteCommand;
use App\Domain\Invoicing\Application\Pipeline\UpdateQuote\UpdateQuoteCommand;
use App\Domain\Invoicing\Entity\QuoteItem;
use App\Domain\Invoicing\Port\InvoicingDefaultsInterface;
use App\Domain\Invoicing\Repository\QuoteRepositoryInterface;
use App\Domain\Invoicing\ValueObject\LineAmounts;
use App\Domain\Invoicing\ValueObject\PriceMethod;
use App\Domain\Invoicing\ValueObject\Unit;
use App\Domain\Invoicing\ValueObject\VatBreakdown;
use App\Domain\Invoicing\ValueObject\VatRate;
use App\Domain\Project\Entity\Project;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use App\UI\Component\DtoValidationTrait;
use DateInterval;
use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class QuoteEditor
{
    use DefaultActionTrait;
    use DtoValidationTrait;

    #[LiveProp]
    public ?string $quoteId = null;

    #[LiveProp(writable: true, onUpdated: 'updatedCustomerId')]
    public string $customerId = '';

    #[LiveProp(writable: true)]
    public string $projectId = '';

    #[LiveProp(writable: true)]
    public string $issuedAt = '';

    #[LiveProp(writable: true)]
    public string $validUntil = '';

    #[LiveProp(writable: true)]
    public string $currency = '';

    #[LiveProp(writable: true)]
    public string $defaultTaxRate = '';

    #[LiveProp(writable: true)]
    public string $priceMethod = PriceMethod::Net->value;

    #[LiveProp(writable: true)]
    public string $notes = '';

    #[LiveProp(writable: true)]
    public string $introText = '';

    /** @var array<int, array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string, discountPercent?: string}> */
    #[LiveProp(writable: true)]
    public array $items = [];

    /**
     * @param iterable<PipelineHandlerInterface> $createHandlers
     * @param iterable<PipelineHandlerInterface> $updateHandlers
     */
    public function __construct(
        private readonly QuoteRepositoryInterface $quoteRepository,
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly ProjectRepositoryInterface $projectRepository,
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $router,
        private readonly ValidatorInterface $validator,
        private readonly DraftPreviewCalculator $preview,
        private readonly InvoicingDefaultsInterface $defaults,
        private readonly TranslatorInterface $translator,
        #[AutowireIterator('app.quote.create')] private readonly iterable $createHandlers,
        #[AutowireIterator('app.quote.update')] private readonly iterable $updateHandlers,
    ) {
    }

    public function mount(?string $quoteId = null): void
    {
        if ($quoteId !== null) {
            $this->quoteId = $quoteId;
            $quote = $this->quoteRepository->findById($quoteId);
            if ($quote !== null) {
                $this->customerId     = $quote->getCustomer()->getId();
                $this->projectId      = $quote->getProject()?->getId() ?? '';
                $this->issuedAt       = $quote->getIssuedAt()->format('Y-m-d');
                $this->validUntil     = ($quote->getValidUntil() ?? new \DateTimeImmutable())->format('Y-m-d');
                $this->currency       = $quote->getCurrency();
                $this->defaultTaxRate = $quote->getDefaultTaxRate();
                $this->priceMethod    = $quote->getPriceMethod()->value;
                $this->notes          = $quote->getNotes() ?? '';
                $this->introText      = $quote->getIntroText() ?? '';
                $this->items = array_values($quote->getItems()->map(
                    static fn (QuoteItem $i) => [
                        'description' => $i->getDescription(),
                        'quantity'    => $i->getQuantity(),
                        'unit'        => $i->getUnit(),
                        'unitPrice'   => $i->getUnitPrice(),
                        'taxRate'     => $i->getTaxRate(),
                        'discountPercent' => $i->getDiscountPercent(),
                    ],
                )->toArray());
                return;
            }
        }

        $today = new DateTimeImmutable();
        $this->issuedAt   = $today->format('Y-m-d');
        $this->validUntil = $today->add(new DateInterval('P14D'))->format('Y-m-d');
        $this->currency       = $this->defaults->currency();
        $this->defaultTaxRate = $this->defaults->vatRate()->value;
        $this->items          = [$this->emptyItem('0')];
    }

    public function updatedCustomerId(): void
    {
        $rate = $this->resolveHourlyRate();
        $this->items = array_map(
            static fn (array $item) => $item['unit'] === Unit::HOUR ? array_merge($item, ['unitPrice' => $rate]) : $item,
            $this->items,
        );
    }

    #[LiveAction]
    public function addItem(): void
    {
        $rate = $this->resolveHourlyRate();
        $this->items[] = $this->emptyItem($rate);
    }

    /** @return array{description: string, quantity: string, unit: string, unitPrice: string, taxRate: string, discountPercent: string} */
    private function emptyItem(string $unitPrice): array
    {
        return ['description' => '', 'quantity' => '1', 'unit' => Unit::HOUR, 'unitPrice' => $unitPrice, 'taxRate' => $this->defaultTaxRate, 'discountPercent' => '0'];
    }

    /** @return list<string> */
    public function getUnits(): array
    {
        return $this->defaults->units();
    }

    /** @return list<string> */
    public function getCurrencies(): array
    {
        return array_values(array_unique([...$this->defaults->currencies(), $this->currency]));
    }

    private function resolveHourlyRate(): string
    {
        if ($this->customerId === '') {
            return '0';
        }
        $customer = $this->customerRepository->findById($this->customerId);

        return ($customer !== null && $customer->getHourlyRate() !== null) ? $customer->getHourlyRate() : '0';
    }

    #[LiveAction]
    public function removeItem(#[LiveArg] int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    #[LiveAction]
    public function save(): ?RedirectResponse
    {
        $data                 = new QuoteFormData();
        $data->customerId     = $this->customerId;
        $data->projectId      = $this->projectId;
        $data->issuedAt       = $this->issuedAt;
        $data->validUntil     = $this->validUntil;
        $data->currency       = $this->currency;
        $data->defaultTaxRate = $this->defaultTaxRate;
        $data->priceMethod    = $this->priceMethod;
        $data->notes          = $this->notes;
        $data->introText      = $this->introText;
        $data->items          = $this->items;

        if (!$this->validateDto($this->validator, $data)) {
            return null;
        }

        if ($this->quoteId !== null) {
            $quote = $this->quoteRepository->findById($this->quoteId);
            if ($quote === null) {
                return new RedirectResponse($this->router->generate('app_quote_index'));
            }
            new PipelineProcessor($this->updateHandlers)->run(new UpdateQuoteCommand($quote, $data));
            $quoteId = $quote->getId();
        } else {
            $command = new CreateQuoteCommand($data);
            new PipelineProcessor($this->createHandlers)->run($command);
            assert($command->result !== null);
            $quoteId = $command->result->getId();
        }

        $session = $this->requestStack->getSession();
        if ($session instanceof \Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('success', $this->translator->trans('Quote saved successfully.'));
        }

        return new RedirectResponse($this->router->generate('app_quote_show', ['id' => $quoteId]));
    }

    public function getPreview(): VatBreakdown
    {
        return $this->preview->breakdown($this->items, $this->priceMethod, $this->currency, $this->defaultTaxRate);
    }

    /** @param array<string, mixed> $item */
    public function lineAmounts(array $item): ?LineAmounts
    {
        return $this->preview->lineAmounts($item, $this->priceMethod, $this->currency, $this->defaultTaxRate);
    }

    public function getNetTotal(): string
    {
        return $this->getPreview()->netTotal()->toDecimal();
    }

    public function getTaxTotal(): string
    {
        return $this->getPreview()->vatTotal()->toDecimal();
    }

    public function getGrossTotal(): string
    {
        return $this->getPreview()->grossTotal()->toDecimal();
    }

    /** @return list<VatRate> */
    public function getVatRates(): array
    {
        return VatRate::selectable();
    }

    /** @return list<PriceMethod> */
    public function getPriceMethods(): array
    {
        return PriceMethod::cases();
    }

    /** @return Customer[] */
    public function getAvailableCustomers(): array
    {
        return $this->customerRepository->findSelectable($this->customerId);
    }

    /** @return Project[] */
    public function getAvailableProjects(): array
    {
        if ($this->customerId === '') {
            return [];
        }
        $customer = $this->customerRepository->findById($this->customerId);

        return $customer !== null ? $this->projectRepository->findByCustomer($customer) : [];
    }
}
