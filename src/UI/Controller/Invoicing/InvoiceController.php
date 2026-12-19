<?php

declare(strict_types=1);

namespace App\UI\Controller\Invoicing;

use App\Domain\Invoicing\Application\Data\InvoiceFormData;
use App\Domain\Invoicing\Application\Pipeline\CancelInvoice\CancelInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\CreateCorrection\CreateCorrectionCommand;
use App\Domain\Invoicing\Application\Pipeline\CreateInvoice\CreateInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\CreateInvoiceFromTimeTracking\CreateInvoiceFromTimeTrackingCommand;
use App\Domain\Invoicing\Application\Pipeline\RegisterInvoicePayment\RegisterInvoicePaymentCommand;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Repository\InvoiceRepositoryInterface;
use App\Domain\Invoicing\Application\Pipeline\DeleteInvoice\DeleteInvoiceCommand;
use App\Domain\Invoicing\Application\Pipeline\GenerateInvoicePdf\GenerateInvoicePdfCommand;
use App\Domain\Invoicing\Application\Pipeline\SendInvoiceEmail\SendInvoiceEmailCommand;
use App\Domain\Invoicing\Entity\Invoice;
use App\Domain\Invoicing\Infrastructure\DoctrineInvoicePdfRecordRepository;
use App\Domain\Project\Repository\ProjectRepositoryInterface;
use App\Domain\TimeTracking\Repository\TimeRecordRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use App\UI\Controller\AppController;
use SimpleThings\EntityAudit\AuditReader;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use DateTimeImmutable;

#[IsGranted('ROLE_USER')]
#[Route('/invoices', name: 'app_invoice_')]
final class InvoiceController extends AppController
{
    /**
     * @param iterable<PipelineHandlerInterface> $generatePdfHandlers
     * @param iterable<PipelineHandlerInterface> $sendEmailHandlers
     * @param iterable<PipelineHandlerInterface> $fromTimeTrackingHandlers
     * @param iterable<PipelineHandlerInterface> $deleteHandlers
     * @param iterable<PipelineHandlerInterface> $cancelHandlers
     * @param iterable<PipelineHandlerInterface> $correctionHandlers
     * @param iterable<PipelineHandlerInterface> $registerPaymentHandlers
     * @param iterable<PipelineHandlerInterface> $createHandlers
     */
    public function __construct(
        private readonly DoctrineInvoicePdfRecordRepository $pdfRecords,
        private readonly AuditReader $auditReader,
        private readonly ProjectRepositoryInterface $projectRepository,
        private readonly TimeRecordRepositoryInterface $timeRecordRepository,
        #[AutowireIterator('app.invoice.generate_pdf')] private readonly iterable $generatePdfHandlers,
        #[AutowireIterator('app.invoice.send_email')] private readonly iterable $sendEmailHandlers,
        #[AutowireIterator('app.invoice.from_time_tracking')] private readonly iterable $fromTimeTrackingHandlers,
        #[AutowireIterator('app.invoice.delete')] private readonly iterable $deleteHandlers,
        #[AutowireIterator('app.invoice.cancel')] private readonly iterable $cancelHandlers,
        #[AutowireIterator('app.invoice.create_correction')] private readonly iterable $correctionHandlers,
        #[AutowireIterator('app.invoice.register_payment')] private readonly iterable $registerPaymentHandlers,
        #[AutowireIterator('app.invoice.create')] private readonly iterable $createHandlers,
        private readonly InvoiceRepositoryInterface $invoices,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('', name: 'index')]
    public function index(): Response
    {
        return $this->render('views/invoicing/invoice/index.html.twig');
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request): Response
    {
        $kind = InvoiceKind::tryFrom($request->query->getString('kind')) ?? InvoiceKind::Vat;

        return $this->render('views/invoicing/invoice/new.html.twig', ['kind' => $kind]);
    }

    #[Route('/from-time-tracking', name: 'from_time_tracking', methods: ['GET'], condition: "request.headers.get('Turbo-Frame')")]
    public function fromTimeTracking(Request $request): Response
    {
        $projectId       = (string) $request->query->get('projectId', '');
        $selectedProject = $projectId !== '' ? $this->projectRepository->findById($projectId) : null;
        $records         = $selectedProject !== null
            ? $this->timeRecordRepository->findUninvoicedByProject($selectedProject)
            : [];

        return $this->render('views/invoicing/invoice/from_time_tracking.html.twig', [
            'projects'        => $this->projectRepository->findAll(),
            'selectedProject' => $selectedProject,
            'records'         => $records,
        ]);
    }

    #[Route('/from-time-tracking', name: 'from_time_tracking_create', methods: ['POST'])]
    public function fromTimeTrackingCreate(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('from_time_tracking', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $projectId       = (string) $request->request->get('projectId', '');
        $selectedProject = $projectId !== '' ? $this->projectRepository->findById($projectId) : null;

        if ($selectedProject === null) {
            $this->addFlash('error', $this->translator->trans('invoice.flash.project_not_found', [], 'invoice'));
            return $this->redirectToReferer($request, 'app_invoice_from_time_tracking');
        }

        /** @var string[] $recordIds */
        $recordIds = $request->request->all('recordIds');
        $command   = new CreateInvoiceFromTimeTrackingCommand($selectedProject, $recordIds);
        new PipelineProcessor($this->fromTimeTrackingHandlers)->run($command);

        $this->addFlash('success', $this->translator->trans('invoice.flash.from_time_tracking', ['%count%' => count($recordIds)], 'invoice'));

        assert($command->result !== null);
        return $this->redirectToRoute('app_invoice_show', ['id' => $command->result->getId()]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '[0-9a-f-]{36}'])]
    public function show(Invoice $invoice): Response
    {
        $allRevisions = $this->auditReader->findRevisions(Invoice::class, $invoice->getId());
        $revisions = [];

        foreach ($allRevisions as $i => $revision) {
            $currentRev = (int) $revision->getRev();
            $previousRev = isset($allRevisions[$i + 1]) ? (int) $allRevisions[$i + 1]->getRev() : null;

            if ($previousRev === null) {
                // First revision is always kept
                $revisions[] = $revision;
                continue;
            }

            $currentEntity = $this->auditReader->find(Invoice::class, $invoice->getId(), $currentRev);
            $previousEntity = $this->auditReader->find(Invoice::class, $invoice->getId(), $previousRev);

            $hasChanges = $currentEntity->getNumber() !== $previousEntity->getNumber()
                || $currentEntity->getCustomer()->getId() !== $previousEntity->getCustomer()->getId()
                || $currentEntity->getIssuedAt()->format('Y-m-d') !== $previousEntity->getIssuedAt()->format('Y-m-d')
                || $currentEntity->getDueAt()->format('Y-m-d') !== $previousEntity->getDueAt()->format('Y-m-d')
                || $currentEntity->getCurrency() !== $previousEntity->getCurrency()
                || $currentEntity->getDefaultVatRate() !== $previousEntity->getDefaultVatRate()
                || $currentEntity->getStatus() !== $previousEntity->getStatus()
                || $currentEntity->getGrossTotal() !== $previousEntity->getGrossTotal()
                || $currentEntity->getPaidAmount() !== $previousEntity->getPaidAmount()
                || $currentEntity->getBankAccount() !== $previousEntity->getBankAccount()
                || $currentEntity->getPaymentTerms() !== $previousEntity->getPaymentTerms()
                || $currentEntity->getNotes() !== $previousEntity->getNotes()
                || json_encode($currentEntity->getItemsSnapshot()) !== json_encode($previousEntity->getItemsSnapshot());

            if ($hasChanges) {
                $revisions[] = $revision;
            }
        }

        return $this->render('views/invoicing/invoice/show.html.twig', [
            'invoice'     => $invoice,
            'pdfs'        => $this->pdfRecords->findByInvoice($invoice),
            'revisions'   => $revisions,
            'corrections' => $this->invoices->findCorrectionsOf($invoice),
        ]);
    }

    #[Route('/{id}/revision/{rev}', name: 'revision_view', requirements: ['id' => '[0-9a-f-]{36}', 'rev' => '\d+'])]
    public function revisionView(Invoice $invoice, int $rev): Response
    {
        $entity       = $this->auditReader->find(Invoice::class, $invoice->getId(), $rev);
        $revisionInfo = $this->auditReader->findRevision($rev);

        return $this->render('views/invoicing/invoice/revision_modal.html.twig', [
            'invoice'      => $invoice,
            'entity'       => $entity,
            'revisionInfo' => $revisionInfo,
            'rev'          => $rev,
            'mode'         => 'view',
            'previous'     => null,
        ]);
    }

    #[Route('/{id}/revision/{rev}/diff', name: 'revision_diff', requirements: ['id' => '[0-9a-f-]{36}', 'rev' => '\d+'])]
    public function revisionDiff(Invoice $invoice, int $rev): Response
    {
        $allRevisions = $this->auditReader->findRevisions(Invoice::class, $invoice->getId());

        $currentRevision  = null;
        $previousRevision = null;
        foreach ($allRevisions as $i => $revision) {
            if ((int) $revision->getRev() === $rev) {
                $currentRevision  = $revision;
                $previousRevision = $allRevisions[$i + 1] ?? null;
                break;
            }
        }

        if ($currentRevision === null) {
            throw $this->createNotFoundException('Revision not found.');
        }

        $entity   = $this->auditReader->find(Invoice::class, $invoice->getId(), $rev);
        $previous = $previousRevision !== null
            ? $this->auditReader->find(Invoice::class, $invoice->getId(), (int) $previousRevision->getRev())
            : null;

        return $this->render('views/invoicing/invoice/revision_modal.html.twig', [
            'invoice'      => $invoice,
            'entity'       => $entity,
            'revisionInfo' => $currentRevision,
            'rev'          => $rev,
            'mode'         => 'diff',
            'previous'     => $previous,
        ]);
    }

    #[Route('/{id}/generate-pdf', name: 'generate_pdf', methods: ['POST'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function generatePdf(Invoice $invoice, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('generate_pdf_invoice_' . $invoice->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $duplicate = $request->request->getBoolean('duplicate');
        if (!$this->runGuarded($this->generatePdfHandlers, new GenerateInvoicePdfCommand($invoice, $duplicate))) {
            return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
        }

        $this->addFlash('success', $this->translator->trans($duplicate ? 'invoice.flash.duplicate_generated' : 'invoice.flash.pdf_generated', [], 'invoice'));

        return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
    }

    #[Route('/{id}/pdf/{pdfId}', name: 'download_pdf', requirements: ['id' => '[0-9a-f-]{36}', 'pdfId' => '[0-9a-f-]{36}'])]
    public function downloadPdf(Invoice $invoice, string $pdfId): Response
    {
        $record = $this->pdfRecords->find($pdfId);
        if ($record === null || $record->getInvoice()->getId() !== $invoice->getId()) {
            throw $this->createNotFoundException('PDF not found.');
        }

        if (!is_file($record->getFilePath())) {
            throw $this->createNotFoundException('PDF file missing from disk.');
        }

        $safeFileName = str_replace(['/', '\\'], '-', $record->getFileName());
        $response     = new BinaryFileResponse($record->getFilePath());
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $safeFileName);

        return $response;
    }

    #[Route('/{id}/send-email', name: 'send_email', methods: ['POST'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function sendEmail(Invoice $invoice, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('send_email_invoice_' . $invoice->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $customerEmail = $invoice->getCustomer()->getEmail();
        if ($customerEmail === null) {
            $this->addFlash('error', $this->translator->trans('invoice.flash.no_email', [], 'invoice'));
            return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
        }

        $pdfId = (string) $request->request->get('pdf_id');
        if (!$this->runGuarded($this->sendEmailHandlers, new SendInvoiceEmailCommand($invoice, $pdfId !== '' ? $pdfId : null))) {
            return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
        }

        $this->addFlash('success', $this->translator->trans('invoice.flash.sent', ['%email%' => $customerEmail], 'invoice'));

        return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
    }

    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function cancel(Invoice $invoice, Request $request): Response
    {
        $this->assertCsrf('cancel_invoice_' . $invoice->getId(), $request);

        if ($this->runGuarded($this->cancelHandlers, new CancelInvoiceCommand($invoice))) {
            $this->addFlash('success', $this->translator->trans('invoice.flash.cancelled', [], 'invoice'));
        }

        return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
    }

    #[Route('/{id}/correction', name: 'correction', methods: ['POST'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function correction(Invoice $invoice, Request $request): Response
    {
        $this->assertCsrf('correct_invoice_' . $invoice->getId(), $request);

        $command = new CreateCorrectionCommand($invoice);
        if (!$this->runGuarded($this->correctionHandlers, $command) || $command->result === null) {
            return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
        }

        $this->addFlash('success', $this->translator->trans('invoice.flash.correction_created', [], 'invoice'));

        return $this->redirectToRoute('app_invoice_show', ['id' => $command->result->getId()]);
    }

    #[Route('/{id}/convert', name: 'convert', methods: ['POST'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function convert(Invoice $invoice, Request $request): Response
    {
        $this->assertCsrf('convert_invoice_' . $invoice->getId(), $request);

        $target = InvoiceKind::tryFrom($request->request->getString('kind')) ?? InvoiceKind::Vat;
        $data   = InvoiceFormData::fromInvoice($invoice);
        $today  = new DateTimeImmutable('today');

        $data->kind              = $target->value;
        $data->numberingSeriesId = '';
        $data->issuedAt          = $today->format('Y-m-d');
        $data->dueAt             = $today->modify(sprintf('+%d days', $invoice->getPaymentDays()))->format('Y-m-d');
        $data->advanceAmount     = '';
        $data->advanceInvoiceIds = $target === InvoiceKind::Final && $invoice->getKind() === InvoiceKind::Advance ? [$invoice->getId()] : [];

        $command = new CreateInvoiceCommand($data);
        if (!$this->runGuarded($this->createHandlers, $command) || $command->result === null) {
            return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
        }

        $this->addFlash('success', $this->translator->trans('invoice.flash.converted', [], 'invoice'));

        return $this->redirectToRoute('app_invoice_show', ['id' => $command->result->getId()]);
    }

    #[Route('/{id}/payment', name: 'register_payment', methods: ['POST'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function registerPayment(Invoice $invoice, Request $request): Response
    {
        $this->assertCsrf('payment_invoice_' . $invoice->getId(), $request);

        $paidAt = DateTimeImmutable::createFromFormat('!Y-m-d', $request->request->getString('paid_at'));
        $amount = str_replace([' ', ','], ['', '.'], $request->request->getString('amount'));
        $command = new RegisterInvoicePaymentCommand($invoice, $amount, $paidAt !== false ? $paidAt : new DateTimeImmutable('today'));

        if ($this->runGuarded($this->registerPaymentHandlers, $command)) {
            $this->addFlash('success', $this->translator->trans('invoice.flash.payment_registered', [], 'invoice'));
        }

        return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '[0-9a-f-]{36}'])]
    public function delete(Invoice $invoice, Request $request): Response
    {
        if ($this->isCsrfTokenValid('delete_invoice_' . $invoice->getId(), (string) $request->request->get('_token'))) {
            if (!$this->runGuarded($this->deleteHandlers, new DeleteInvoiceCommand($invoice))) {
                return $this->redirectToRoute('app_invoice_show', ['id' => $invoice->getId()]);
            }
            $this->addFlash('success', $this->translator->trans('invoice.flash.deleted', [], 'invoice'));
        }

        return $this->redirectToRoute('app_invoice_index');
    }

    /** @param iterable<PipelineHandlerInterface> $handlers */
    private function runGuarded(iterable $handlers, object $command): bool
    {
        try {
            new PipelineProcessor($handlers)->run($command);
        } catch (InvoiceRuleViolation $violation) {
            foreach ($violation->keys() as $key) {
                $this->addFlash('error', $this->translator->trans($key, [], 'invoice'));
            }

            return false;
        }

        return true;
    }

    private function assertCsrf(string $id, Request $request): void
    {
        if (!$this->isCsrfTokenValid($id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
    }
}
