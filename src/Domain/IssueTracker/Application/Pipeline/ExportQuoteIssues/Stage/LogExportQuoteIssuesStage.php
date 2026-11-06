<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application\Pipeline\ExportQuoteIssues\Stage;

use App\Domain\IssueTracker\Application\Pipeline\ExportQuoteIssues\ExportQuoteIssuesCommand;
use App\Infrastructure\Pipeline\AbstractLogStage;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.issue_tracker.export_quote', attributes: ['priority' => -200])]
final readonly class LogExportQuoteIssuesStage extends AbstractLogStage
{
    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof ExportQuoteIssuesCommand);

        $this->logUserAction(
            "Quote #{$payload->quote->getNumber()} exported to {$payload->project->getTrackerType()->label()}",
            'issue_tracker',
            [
                'quote_id'   => $payload->quote->getId(),
                'project_id' => $payload->project->getId(),
                'created'    => $payload->created,
                'skipped'    => $payload->skipped,
                'error'      => $payload->error,
            ],
        );

        return $payload;
    }
}
