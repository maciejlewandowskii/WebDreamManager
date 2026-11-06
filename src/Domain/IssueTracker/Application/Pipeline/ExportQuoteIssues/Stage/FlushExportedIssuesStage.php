<?php

declare(strict_types=1);

namespace App\Domain\IssueTracker\Application\Pipeline\ExportQuoteIssues\Stage;

use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.issue_tracker.export_quote', attributes: ['priority' => 100])]
final readonly class FlushExportedIssuesStage implements PipelineHandlerInterface
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function handle(mixed $payload): mixed
    {
        $this->em->flush();

        return $payload;
    }
}
