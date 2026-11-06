<?php

declare(strict_types=1);

namespace App\UI\Form;

use App\Domain\IssueTracker\Entity\ExternalIssue;
use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\Project\Entity\Project;
use App\Domain\TimeTracking\Application\Data\TimeRecordData;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** @extends AbstractType<mixed> */
final class TimeRecordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $data         = $builder->getData();
        $currentIssue = $data instanceof TimeRecordData ? $data->externalIssue : null;

        $builder
            ->add('title', TextType::class, [
                'label'      => 'Title',
                'attr'       => ['placeholder' => 'What did you work on?'],
                'empty_data' => '',
            ])
            ->add('project', EntityType::class, [
                'class'        => Project::class,
                'label'        => 'Project',
                'choice_label' => 'name',
                'placeholder'  => '— Select project —',
            ])
            ->add('externalIssue', EntityType::class, [
                'class'         => ExternalIssue::class,
                'label'         => 'Linked Issue',
                'required'      => false,
                'placeholder'   => '— No issue —',
                'choice_label'  => static fn (ExternalIssue $issue): string => $issue->getDisplayName(),
                'group_by'      => static fn (ExternalIssue $issue): string => $issue->getProject()->getName(),
                'query_builder' => static fn (EntityRepository $repository): QueryBuilder => self::linkableIssues(
                    $repository,
                    $currentIssue,
                ),
            ])
            ->add('date', DateType::class, [
                'label'  => 'Date',
                'widget' => 'single_text',
                'input'  => 'datetime_immutable',
            ])
            ->add('spentHours', NumberType::class, [
                'label'   => 'Spent Hours',
                'scale'   => 2,
                'attr'    => ['min' => 0, 'step' => 0.25, 'placeholder' => '0'],
            ])
            ->add('estimatedHours', NumberType::class, [
                'label'    => 'Estimated Hours',
                'required' => false,
                'scale'    => 2,
                'attr'     => ['min' => 0, 'step' => 0.25, 'placeholder' => 'Optional'],
            ])
            ->add('description', TextareaType::class, [
                'label'    => 'Description',
                'required' => false,
                'attr'     => ['rows' => 3, 'placeholder' => 'Details about the work done…'],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Save Record',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class'  => TimeRecordData::class,
            'constraints' => [new Assert\Callback(self::validateIssueProject(...))],
        ]);
    }

    /** @param EntityRepository<ExternalIssue> $repository */
    private static function linkableIssues(EntityRepository $repository, ?ExternalIssue $currentIssue): QueryBuilder
    {
        $qb = $repository->createQueryBuilder('i')
            ->innerJoin('i.project', 'p')
            ->addSelect('p')
            ->where('i.trackerType = p.trackerType AND i.status IN (:open)')
            ->setParameter('open', array_map(static fn (IssueStatus $s): string => $s->value, IssueStatus::openCases()))
            ->orderBy('p.name', 'ASC')
            ->addOrderBy('i.externalNumber', 'DESC');

        if ($currentIssue !== null) {
            $qb->orWhere('i = :current')->setParameter('current', $currentIssue);
        }

        return $qb;
    }

    public static function validateIssueProject(mixed $data, ExecutionContextInterface $context): void
    {
        if (!$data instanceof TimeRecordData || $data->externalIssue === null || $data->project === null) {
            return;
        }

        if ($data->externalIssue->getProject()->getId() !== $data->project->getId()) {
            $context->buildViolation('The linked issue must belong to the selected project.')
                ->atPath('externalIssue')
                ->addViolation();
        }
    }
}
