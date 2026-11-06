<?php

declare(strict_types=1);

namespace App\Infrastructure\Listing;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;

trait ListCriteriaQueryTrait
{
    private function applyListFilters(QueryBuilder $qb, ListCriteria $criteria, ListQueryFields $fields): void
    {
        if ($criteria->search !== null && ($fields->search !== [] || $fields->fuzzySearch !== [])) {
            $conditions = [];
            foreach ($fields->search as $path) {
                $conditions[] = sprintf('LOWER(%s) LIKE :listSearchLike', $path);
            }

            foreach ($fields->fuzzySearch as $path) {
                $conditions[] = sprintf('LOWER(%s) LIKE :listSearchLike', $path);
                $conditions[] = sprintf('TRGM_MATCH(:listSearch, %s) = true', $path);
            }

            $qb->andWhere(implode(' OR ', $conditions))
                ->setParameter('listSearchLike', '%' . mb_strtolower(addcslashes($criteria->search, '%_\\')) . '%');

            if ($fields->fuzzySearch !== []) {
                $qb->setParameter('listSearch', $criteria->search);
            }
        }

        if ($criteria->status !== null && $fields->status !== null) {
            $qb->andWhere(sprintf('%s = :listStatus', $fields->status))
                ->setParameter('listStatus', $criteria->status);
        }

        if ($criteria->customerId !== null && $fields->customer !== null) {
            $qb->andWhere(sprintf('IDENTITY(%s) = :listCustomer', $fields->customer))
                ->setParameter('listCustomer', $criteria->customerId, 'uuid');
        }

        if ($criteria->projectId !== null && $fields->project !== null) {
            $qb->andWhere(sprintf('IDENTITY(%s) = :listProject', $fields->project))
                ->setParameter('listProject', $criteria->projectId, 'uuid');
        }

        $dateKey = isset($fields->dates[$criteria->dateField ?? '']) ? $criteria->dateField : array_key_first($fields->dates);
        $datePath = $dateKey !== null ? $fields->dates[$dateKey] : null;

        if ($datePath !== null && $criteria->dateFrom !== null) {
            $qb->andWhere(sprintf('%s >= :listDateFrom', $datePath))
                ->setParameter('listDateFrom', $criteria->dateFrom, Types::DATE_IMMUTABLE);
        }

        if ($datePath !== null && $criteria->dateTo !== null) {
            $qb->andWhere(sprintf('%s < :listDateTo', $datePath))
                ->setParameter('listDateTo', $criteria->dateTo->modify('+1 day'), Types::DATE_IMMUTABLE);
        }

        if ($criteria->amountMin !== null && $fields->amount !== null) {
            $qb->andWhere(sprintf('%s >= :listAmountMin', $this->expandListExpression($fields->amount, 'lamin')))
                ->setParameter('listAmountMin', $criteria->amountMin);
        }

        if ($criteria->amountMax !== null && $fields->amount !== null) {
            $qb->andWhere(sprintf('%s <= :listAmountMax', $this->expandListExpression($fields->amount, 'lamax')))
                ->setParameter('listAmountMax', $criteria->amountMax);
        }
    }

    private function applyListSorting(QueryBuilder $qb, ListCriteria $criteria, ListQueryFields $fields): void
    {
        $path = $fields->sort[$criteria->sortBy] ?? null;
        $direction = $criteria->sortDirection;

        if ($path === null) {
            $path = $fields->sort[$fields->defaultSortBy];
            $direction = $fields->defaultSortDirection;
        }

        if (str_starts_with($path, '(')) {
            $qb->addSelect(sprintf('%s AS HIDDEN listSortValue', $this->expandListExpression($path, 'lsort')));
            $path = 'listSortValue';
        }

        $qb->orderBy($path, strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC');
    }

    private function expandListExpression(string $expression, string $alias): string
    {
        return str_replace(ListQueryFields::ALIAS, $alias, $expression);
    }

    private function applyListPagination(QueryBuilder $qb, ListCriteria $criteria): void
    {
        if ($criteria->offset > 0) {
            $qb->setFirstResult($criteria->offset);
        }

        if ($criteria->limit > 0) {
            $qb->setMaxResults($criteria->limit);
        }
    }
}
