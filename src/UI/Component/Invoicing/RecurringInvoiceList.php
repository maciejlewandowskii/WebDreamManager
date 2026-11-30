<?php

declare(strict_types=1);

namespace App\UI\Component\Invoicing;

use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\Entity\RecurringInvoiceStatus;
use App\Domain\Invoicing\Repository\RecurringInvoiceRepositoryInterface;
use App\UI\Component\LivePaginationTrait;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class RecurringInvoiceList
{
    use DefaultActionTrait;
    use LivePaginationTrait;

    private const int PER_PAGE = 25;

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $search = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'resetPage')]
    public string $status = '';

    #[LiveProp]
    public string $customerId = '';

    #[LiveProp]
    public bool $compact = false;

    public function __construct(private readonly RecurringInvoiceRepositoryInterface $repository) {}

    public function resetPage(): void
    {
        $this->page = 1;
    }

    /** @return RecurringInvoice[] */
    public function getRecurringInvoices(): array
    {
        return $this->repository->findFiltered(
            $this->searchFilter(),
            $this->statusFilter(),
            $this->customerFilter(),
            ($this->page - 1) * self::PER_PAGE,
            self::PER_PAGE,
        );
    }

    public function getTotal(): int
    {
        return $this->repository->countFiltered($this->searchFilter(), $this->statusFilter(), $this->customerFilter());
    }

    /** @return RecurringInvoiceStatus[] */
    public function getStatuses(): array
    {
        return RecurringInvoiceStatus::cases();
    }

    private function searchFilter(): ?string
    {
        $search = trim($this->search);

        return $search !== '' ? $search : null;
    }

    private function statusFilter(): ?RecurringInvoiceStatus
    {
        return RecurringInvoiceStatus::tryFrom($this->status);
    }

    private function customerFilter(): ?string
    {
        return $this->customerId !== '' ? $this->customerId : null;
    }
}
