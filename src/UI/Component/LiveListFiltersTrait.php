<?php

declare(strict_types=1);

namespace App\UI\Component;

use App\Infrastructure\Listing\ListCriteria;
use BackedEnum;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

trait LiveListFiltersTrait
{
    #[LiveProp(writable: true, url: true, onUpdated: 'onFilterUpdated')]
    public string $search = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'onFilterUpdated')]
    public string $status = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'onCustomerFilterUpdated')]
    public string $customerId = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'onFilterUpdated')]
    public string $projectId = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'onFilterUpdated')]
    public string $dateField = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'onFilterUpdated')]
    public string $dateFrom = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'onFilterUpdated')]
    public string $dateTo = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'onFilterUpdated')]
    public string $amountMin = '';

    #[LiveProp(writable: true, url: true, onUpdated: 'onFilterUpdated')]
    public string $amountMax = '';

    /** @return BackedEnum[] */
    abstract public function getStatusOptions(): array;

    /** @return array<string, string> */
    abstract public function getDateFieldOptions(): array;

    public function onFilterUpdated(): void
    {
        $this->page = 1;
    }

    public function onCustomerFilterUpdated(): void
    {
        $this->projectId = '';
        $this->page = 1;
    }

    #[LiveAction]
    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->customerId = '';
        $this->projectId = '';
        $this->dateField = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->amountMin = '';
        $this->amountMax = '';
        $this->page = 1;
    }

    /** @return array<string, string> */
    public function getFilterValues(): array
    {
        return [
            'search'     => $this->search,
            'status'     => $this->status,
            'customerId' => $this->customerId,
            'projectId'  => $this->projectId,
            'dateField'  => $this->dateField,
            'dateFrom'   => $this->dateFrom,
            'dateTo'     => $this->dateTo,
            'amountMin'  => $this->amountMin,
            'amountMax'  => $this->amountMax,
        ];
    }

    public function hasActiveFilters(): bool
    {
        $values = $this->getFilterValues();
        unset($values['dateField']);

        return array_filter($values, static fn (string $value): bool => trim($value) !== '') !== [];
    }

    private function buildListCriteria(): ListCriteria
    {
        $statusValues = array_map(
            static fn (BackedEnum $case): string => (string) $case->value,
            $this->getStatusOptions(),
        );

        $search = trim($this->search);

        return new ListCriteria(
            search: $search !== '' ? $search : null,
            status: in_array($this->status, $statusValues, true) ? $this->status : null,
            customerId: Uuid::isValid($this->customerId) ? $this->customerId : null,
            projectId: Uuid::isValid($this->projectId) ? $this->projectId : null,
            dateField: array_key_exists($this->dateField, $this->getDateFieldOptions()) ? $this->dateField : null,
            dateFrom: $this->parseFilterDate($this->dateFrom),
            dateTo: $this->parseFilterDate($this->dateTo),
            amountMin: $this->parseFilterAmount($this->amountMin),
            amountMax: $this->parseFilterAmount($this->amountMax),
            sortBy: $this->sortBy,
            sortDirection: $this->sortDirection,
            offset: ($this->page - 1) * static::PER_PAGE,
            limit: static::PER_PAGE,
        );
    }

    private function parseFilterDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    private function parseFilterAmount(string $value): ?string
    {
        $normalized = str_replace([' ', ','], ['', '.'], trim($value));

        return is_numeric($normalized) ? $normalized : null;
    }
}
