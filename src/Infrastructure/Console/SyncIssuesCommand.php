<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Domain\IssueTracker\Application\IssueTrackerClientRegistry;
use App\Domain\IssueTracker\Application\Pipeline\SyncIssues\SyncIssuesCommand as SyncIssuesPipelineCommand;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

#[AsCommand(name: 'app:issues:sync', description: 'Sync issues for every project linked to an issue tracker')]
final class SyncIssuesCommand extends Command
{
    /** @param iterable<PipelineHandlerInterface> $syncHandlers */
    public function __construct(
        #[AutowireIterator('app.issue_tracker.sync')] private readonly iterable $syncHandlers,
        private readonly IssueTrackerClientRegistry $registry,
        private readonly ProjectRepositoryInterface $projectRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io     = new SymfonyStyle($input, $output);
        $failed = 0;

        foreach ($this->projectRepository->findWithTracker() as $project) {
            if (!$this->registry->isAvailableFor($project)) {
                $io->note("{$project->getName()}: {$project->getTrackerType()->label()} integration is not configured, skipped.");
                continue;
            }

            $command = new SyncIssuesPipelineCommand($project);
            try {
                new PipelineProcessor($this->syncHandlers)->run($command);
                $io->writeln("{$project->getName()}: {$command->getSyncedCount()} synced, {$command->removed} removed.");
            } catch (IssueTrackerException $e) {
                $io->error("{$project->getName()}: {$e->getMessage()}");
                $failed++;
            }
        }

        return $failed === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
