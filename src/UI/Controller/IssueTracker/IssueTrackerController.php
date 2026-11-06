<?php

declare(strict_types=1);

namespace App\UI\Controller\IssueTracker;

use App\Domain\IssueTracker\Application\IssueTrackerClientRegistry;
use App\Domain\IssueTracker\Application\Pipeline\SyncIssues\SyncIssuesCommand;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\Project\Entity\Project;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use App\UI\Controller\AppController;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class IssueTrackerController extends AppController
{
    /** @param iterable<PipelineHandlerInterface> $syncHandlers */
    public function __construct(
        #[AutowireIterator('app.issue_tracker.sync')] private readonly iterable $syncHandlers,
        private readonly IssueTrackerClientRegistry $registry,
        private readonly ProjectRepositoryInterface $projectRepository,
    ) {
    }

    #[Route('/issues', name: 'app_issue_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('views/issue_tracker/index.html.twig');
    }

    #[Route('/issues/sync', name: 'app_issue_sync', methods: ['POST'])]
    public function syncAll(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('sync_issues', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('app_issue_index');
        }

        $synced = 0;
        foreach ($this->projectRepository->findWithTracker() as $project) {
            if ($this->registry->isAvailableFor($project) && $this->runSync($project) !== null) {
                $synced++;
            }
        }

        $this->addFlash('success', "Synced issues for {$synced} project(s).");

        return $this->redirectToRoute('app_issue_index');
    }

    #[Route('/projects/{id}/issues', name: 'app_project_issues', requirements: ['id' => '[0-9a-f-]{36}'], methods: ['GET'])]
    public function project(Project $project): Response
    {
        return $this->render('views/issue_tracker/project.html.twig', [
            'project'   => $project,
            'available' => $this->registry->isAvailableFor($project),
        ]);
    }

    #[Route('/projects/{id}/issues/sync', name: 'app_project_issues_sync', requirements: ['id' => '[0-9a-f-]{36}'], methods: ['POST'])]
    public function syncProject(Project $project, Request $request): Response
    {
        if ($this->isCsrfTokenValid('sync_issues_' . $project->getId(), (string) $request->request->get('_token'))) {
            $command = $this->runSync($project);
            if ($command !== null) {
                $this->addFlash('success', sprintf(
                    'Synced %d issue(s) from %s (%d new, %d removed).',
                    $command->getSyncedCount(),
                    $project->getTrackerType()->label(),
                    $command->created,
                    $command->removed,
                ));
            }
        }

        return $this->redirectToReferer($request, 'app_project_issues', ['id' => $project->getId()]);
    }

    private function runSync(Project $project): ?SyncIssuesCommand
    {
        $command = new SyncIssuesCommand($project);

        try {
            new PipelineProcessor($this->syncHandlers)->run($command);
        } catch (IssueTrackerException $e) {
            $this->addFlash('error', "{$project->getName()}: {$e->getMessage()}");

            return null;
        }

        return $command;
    }
}
