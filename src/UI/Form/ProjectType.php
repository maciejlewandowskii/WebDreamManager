<?php

declare(strict_types=1);

namespace App\UI\Form;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Integration\Application\IntegrationStatusService;
use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\IssueTracker\Entity\TrackerType;
use App\Domain\Project\Application\Data\ProjectData;
use App\Domain\Project\Entity\ProjectStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** @extends AbstractType<mixed> */
final class ProjectType extends AbstractType
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customerRepository,
        private readonly IntegrationStatusService $integrations
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $data = $options['data'] ?? null;
        $currentCustomerId = $data instanceof ProjectData ? $data->customer?->getId() : null;

        $data    = $builder->getData();
        $current = $data instanceof ProjectData ? $data->trackerType : TrackerType::None;

        $builder
            ->add('name', TextType::class, [
                'label'      => 'Project Name',
                'attr'       => ['placeholder' => 'Project name'],
                'empty_data' => '',
            ])
            ->add('customer', EntityType::class, [
                'class'        => Customer::class,
                'choices'      => $this->customerRepository->findSelectable($currentCustomerId),
                'label'        => 'Customer',
                'choice_label' => fn(Customer $c) => $c->getCompany()
                    ? $c->getName() . ' (' . $c->getCompany() . ')'
                    : $c->getName(),
                'placeholder'  => '— Select customer —',
            ])
            ->add('status', EnumType::class, [
                'class'        => ProjectStatus::class,
                'label'        => 'Status',
                'choice_label' => fn(ProjectStatus $s) => $s->label(),
            ])
            ->add('websiteUrl', UrlType::class, [
                'label'         => 'Website URL',
                'required'      => false,
                'default_protocol' => 'https',
                'attr'          => ['placeholder' => 'https://client.example.com'],
            ])
            ->add('trackerType', EnumType::class, [
                'class'        => TrackerType::class,
                'choices'      => $this->availableTrackers($current),
                'label'        => 'Issue Tracker',
                'empty_data'   => TrackerType::None->value,
                'choice_label' => static fn (TrackerType $type): string => $type->label(),
            ])
            ->add('trackerResource', TextType::class, [
                'label'    => 'Tracker Resource',
                'required' => false,
                'help'     => self::resourceHelp(),
                'attr'     => ['placeholder' => 'e.g. owner/repo or PROJECT-KEY'],
            ])
            ->add('budget', NumberType::class, [
                'label'    => 'Monthly Budget (hours)',
                'required' => false,
                'scale'    => 0,
                'attr'     => ['placeholder' => 'e.g. 160'],
            ])
            ->add('description', TextareaType::class, [
                'label'    => 'Description',
                'required' => false,
                'attr'     => ['rows' => 3, 'placeholder' => 'Project description…'],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Save Project',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class'  => ProjectData::class,
            'constraints' => [new Assert\Callback(self::validateTracker(...))],
        ]);
    }

    public static function validateTracker(mixed $data, ExecutionContextInterface $context): void
    {
        if (!$data instanceof ProjectData || $data->trackerType === TrackerType::None) {
            return;
        }

        if ($data->trackerResource === null || trim($data->trackerResource) === '') {
            $context->buildViolation('Enter the {{ tracker }} resource to link.')
                ->setParameter('{{ tracker }}', $data->trackerType->label())
                ->atPath('trackerResource')
                ->addViolation();
        }
    }

    /** @return TrackerType[] */
    private function availableTrackers(TrackerType $current): array
    {
        $types = [];
        foreach (TrackerType::cases() as $type) {
            if ($type === TrackerType::None || $type === $current || $this->integrations->isEnabled($type->value)) {
                $types[] = $type;
            }
        }

        return $types;
    }

    private static function resourceHelp(): string
    {
        $hints = [];
        foreach (TrackerType::cases() as $type) {
            if ($type !== TrackerType::None) {
                $hints[] = $type->label() . ': ' . $type->resourcePlaceholder();
            }
        }

        return implode(' · ', $hints);
    }
}
