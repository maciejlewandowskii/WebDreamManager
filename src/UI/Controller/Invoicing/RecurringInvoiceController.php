<?php

declare(strict_types=1);

namespace App\UI\Controller\Invoicing;

use App\Domain\Invoicing\Application\Pipeline\ChangeRecurringInvoiceStatus\ChangeRecurringInvoiceStatusCommand;
use App\Domain\Invoicing\Application\Pipeline\DeleteRecurringInvoice\DeleteRecurringInvoiceCommand;
use App\Domain\Invoicing\Application\Recurring\RecurringInvoicePlaceholderResolver;
use App\Domain\Invoicing\Application\Recurring\RecurringInvoicePreviewer;
use App\Domain\Invoicing\Entity\RecurringInvoice;
use App\Domain\Invoicing\Entity\RecurringInvoiceAction;
use App\Domain\Invoicing\Repository\RecurringInvoiceRunRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use App\UI\Controller\AppController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[IsGranted('ROLE_USER')]
#[Route('/invoices/recurring', name: 'app_recurring_invoice_')]
final class RecurringInvoiceController extends AppController
{
    private const int UPCOMING_LIMIT = 6;

    /**
     * @param iterable<PipelineHandlerInterface> $changeStatusHandlers
     * @param iterable<PipelineHandlerInterface> $deleteHandlers
     */
    public function __construct(
        private readonly RecurringInvoiceRunRepositoryInterface $runRepository,
        private readonly RecurringInvoicePreviewer $previewer,
        private readonly ClockInterface $clock,
        private readonly TranslatorInterface $translator,
        #[AutowireIterator('app.recurring_invoice.change_status')] private readonly iterable $changeStatusHandlers,
        #[AutowireIterator('app.recurring_invoice.delete')] private readonly iterable $deleteHandlers,
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('views/invoicing/recurring/index.html.twig');
    }

    #[Route('/new', name: 'new', methods: ['GET'])]
    public function new(Request $request): Response
    {
        return $this->render('views/invoicing/recurring/new.html.twig', [
            'customerId' => (string) $request->query->get('customerId', ''),
            'projectId'  => (string) $request->query->get('projectId', ''),
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function show(RecurringInvoice $recurringInvoice): Response
    {
        $upcoming     = $this->previewer->upcoming($recurringInvoice, self::UPCOMING_LIMIT);
        $previewItems = $upcoming !== []
            ? $this->previewer->items($recurringInvoice, $upcoming[0]['period'], $upcoming[0]['date'])
            : [];

        return $this->render('views/invoicing/recurring/show.html.twig', [
            'recurringInvoice' => $recurringInvoice,
            'runs'             => $this->runRepository->findByRecurringInvoice($recurringInvoice),
            'upcoming'         => $upcoming,
            'previewItems'     => $previewItems,
            'today'            => $this->clock->now(),
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function edit(RecurringInvoice $recurringInvoice): Response
    {
        return $this->render('views/invoicing/recurring/edit.html.twig', [
            'recurringInvoice' => $recurringInvoice,
            'placeholders'     => RecurringInvoicePlaceholderResolver::PLACEHOLDERS,
        ]);
    }

    #[Route('/{id}/{action}', name: 'change_status', methods: ['POST'], requirements: ['id' => '[0-9a-f-]{36}', 'action' => 'pause|resume|end'])]
    public function changeStatus(RecurringInvoice $recurringInvoice, string $action, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('recurring_invoice_status_' . $recurringInvoice->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $action = RecurringInvoiceAction::from($action);
        new PipelineProcessor($this->changeStatusHandlers)->run(new ChangeRecurringInvoiceStatusCommand($recurringInvoice, $action));

        $this->addFlash('success', $this->translator->trans('recurring_invoice.flash.' . $action->value));

        return $this->redirectToRoute('app_recurring_invoice_show', ['id' => $recurringInvoice->getId()]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function delete(RecurringInvoice $recurringInvoice, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete_recurring_invoice_' . $recurringInvoice->getId(), (string) $request->request->get('_token'))) {
            new PipelineProcessor($this->deleteHandlers)->run(new DeleteRecurringInvoiceCommand($recurringInvoice));
            $this->addFlash('success', $this->translator->trans('recurring_invoice.flash.deleted'));
        }

        return $this->redirectToRoute('app_recurring_invoice_index');
    }
}
