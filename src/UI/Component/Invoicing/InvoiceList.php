<?php

declare(strict_types=1);

namespace App\UI\Component\Invoicing;

use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Entity\InvoiceStatus;
use App\Domain\Invoicing\Repository\InvoiceRepositoryInterface;
use App\UI\Component\LiveListFiltersTrait;
use App\UI\Component\LivePaginationTrait;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class InvoiceList
{
    use DefaultActionTrait;
    use LiveListFiltersTrait;
    use LivePaginationTrait;

    private const int PER_PAGE = 25;

    #[LiveProp(writable: true, url: true)]
    public string $sortBy = 'issuedAt';

    #[LiveProp(writable: true, url: true)]
    public string $sortDirection = 'DESC';

    public function __construct(
        private readonly InvoiceRepositoryInterface $invoiceRepository,
    ) {
    }

    /** @return Invoice[] */
    public function getInvoices(): array
    {
        return $this->invoiceRepository->findFiltered($this->buildListCriteria());
    }

    public function getTotal(): int
    {
        return $this->invoiceRepository->countFiltered($this->buildListCriteria());
    }

    /** @return InvoiceStatus[] */
    public function getStatusOptions(): array
    {
        return InvoiceStatus::cases();
    }

    /** @return array<string, string> */
    public function getDateFieldOptions(): array
    {
        return [
            'issuedAt' => 'Issued',
            'dueAt'    => 'Due',
        ];
    }

    #[LiveAction]
    public function sortBy(#[LiveArg] string $field): void
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'ASC' ? 'DESC' : 'ASC';
        } else {
            $this->sortBy = $field;
            $this->sortDirection = 'ASC';
        }

        $this->page = 1;
    }
}
