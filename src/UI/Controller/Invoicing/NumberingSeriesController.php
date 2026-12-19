<?php

declare(strict_types=1);

namespace App\UI\Controller\Invoicing;

use App\Domain\Authorization\Entity\Permission;
use App\Domain\Invoicing\Application\Data\NumberingSeriesData;
use App\Domain\Invoicing\Application\Pipeline\SaveNumberingSeries\SaveNumberingSeriesCommand;
use App\Domain\Invoicing\Entity\InvoiceRuleViolation;
use App\Domain\Invoicing\Entity\NumberingSeries;
use App\Domain\Invoicing\Repository\NumberingSeriesRepositoryInterface;
use App\Infrastructure\Pipeline\PipelineHandlerInterface;
use App\Infrastructure\Pipeline\PipelineProcessor;
use App\UI\Controller\AppController;
use App\UI\Form\NumberingSeriesType;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[IsGranted(Permission::InvoiceUpdate->value)]
#[Route('/invoices/series', name: 'app_invoice_series_')]
final class NumberingSeriesController extends AppController
{
    /** @param iterable<PipelineHandlerInterface> $saveHandlers */
    public function __construct(
        private readonly NumberingSeriesRepositoryInterface $series,
        private readonly TranslatorInterface $translator,
        #[AutowireIterator('app.invoice_series.save')] private readonly iterable $saveHandlers,
    ) {
    }

    #[Route('', name: 'index')]
    public function index(): Response
    {
        return $this->render('views/invoicing/series/index.html.twig', [
            'series' => $this->series->findAll(),
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request): Response
    {
        return $this->handleForm($request, new NumberingSeriesData(), null);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '[0-9a-f-]{36}'])]
    public function edit(NumberingSeries $series, Request $request): Response
    {
        return $this->handleForm($request, NumberingSeriesData::fromEntity($series), $series);
    }

    private function handleForm(Request $request, NumberingSeriesData $data, ?NumberingSeries $series): Response
    {
        $form = $this->createForm(NumberingSeriesType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                new PipelineProcessor($this->saveHandlers)->run(new SaveNumberingSeriesCommand($data, $series));
                $this->addFlash('success', $this->translator->trans('invoice.flash.series_saved', [], 'invoice'));

                return $this->redirectToRoute('app_invoice_series_index');
            } catch (InvoiceRuleViolation $violation) {
                foreach ($violation->violations as $broken) {
                    $target = $broken->field !== null ? $form->get($broken->field) : $form;
                    $target->addError(new FormError($this->translator->trans($broken->key, [], 'invoice')));
                }
            }
        }

        return $this->render('views/invoicing/series/form.html.twig', [
            'form'   => $form,
            'series' => $series,
        ], new Response(null, $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
