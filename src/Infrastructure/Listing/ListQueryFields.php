<?php

declare(strict_types=1);

namespace App\Infrastructure\Listing;

final readonly class ListQueryFields
{
    public const string ALIAS = '{alias}';

    /**
     * Sort values and the amount may be a "(SELECT …)" subquery; ALIAS inside it is replaced with a unique DQL alias.
     *
     * @param string[]              $search      DQL paths matched by substring (e.g. document numbers)
     * @param string[]              $fuzzySearch DQL paths matched by substring or trigram similarity (e.g. names)
     * @param array<string, string> $sort   sort key => DQL path or subquery
     * @param array<string, string> $dates  date field key => DQL path; the first entry is the default
     */
    public function __construct(
        public array $search,
        public array $sort,
        public string $defaultSortBy,
        public string $defaultSortDirection = 'DESC',
        public ?string $status = null,
        public ?string $customer = null,
        public ?string $project = null,
        public array $dates = [],
        public ?string $amount = null,
        public array $fuzzySearch = [],
    ) {
    }
}
