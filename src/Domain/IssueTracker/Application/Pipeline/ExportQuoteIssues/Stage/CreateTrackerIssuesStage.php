<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application\Pipeline\ExportQuoteIssues\Stage;

use App\Domain\Invoicing\Entity\Quote;
use App\Domain\Invoicing\Entity\QuoteItem;
use App\Domain\IssueTracker\Application\IssueTrackerClientRegistry;
use App\Domain\IssueTracker\Application\Pipeline\ExportQuoteIssues\ExportQuoteIssuesCommand;
use App\Domain\IssueTracker\Entity\ExternalIssue;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\IssueTracker\Repository\ExternalIssueRepositoryInterface;
use App\Domain\IssueTracker\ValueObject\NewIssue;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.issue_tracker.export_quote', attributes: ['priority' => 200])]
final readonly class CreateTrackerIssuesStage implements PipelineHandlerInterface
{
    public function __construct(
        private IssueTrackerClientRegistry $registry,
        private ExternalIssueRepositoryInterface $issues,
    ) {
    }

    public function handle(mixed $payload): mixed
    {
        assert($payload instanceof ExportQuoteIssuesCommand);

        $project  = $payload->project;
        $type     = $project->getTrackerType();
        $resource = (string) $project->getTrackerResource();
        $client   = $this->registry->forProject($project);

        $exportedTitles = [];
        foreach ($this->issues->findByQuote($payload->quote, $project, $type) as $existing) {
            $exportedTitles[mb_strtolower($existing->getTitle())] = true;
        }

        foreach ($payload->quote->getItems() as $item) {
            $title = mb_substr(trim($item->getDescription()), 0, 255);
            if ($title === '' || isset($exportedTitles[mb_strtolower($title)])) {
                $payload->skipped++;
                continue;
            }

            try {
                $remote = $client->createIssue($resource, new NewIssue($title, $this->describe($payload->quote, $item)));
            } catch (IssueTrackerException $e) {
                $payload->error = $e->getMessage();
                break;
            }

            $issue = new ExternalIssue($project, $type, $remote);
            $issue->setQuote($payload->quote);
            $this->issues->save($issue, flush: false);

            $exportedTitles[mb_strtolower($title)] = true;
            $payload->created++;
        }

        return $payload;
    }

    private function describe(Quote $quote, QuoteItem $item): string
    {
        return sprintf(
            'Created from quote %s: %s %s × %s %s',
            $quote->getNumber(),
            $item->getQuantity(),
            $item->getUnit(),
            $item->getUnitPrice(),
            $quote->getCurrency(),
        );
    }
}
