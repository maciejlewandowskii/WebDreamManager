<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application\Pipeline\ExportQuoteIssues;

use App\Domain\Invoicing\Entity\Quote;
use App\Domain\Project\Entity\Project;

final class ExportQuoteIssuesCommand
{
    public int $created = 0;

    public int $skipped = 0;

    public ?string $error = null;

    public function __construct(
        public readonly Quote $quote,
        public readonly Project $project,
    ) {
    }
}
