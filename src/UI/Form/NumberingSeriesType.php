<?php

declare(strict_types=1);

namespace App\UI\Form;

use App\Domain\Invoicing\Application\Data\NumberingSeriesData;
use App\Domain\Invoicing\Entity\InvoiceKind;
use App\Domain\Invoicing\Entity\NumberingReset;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<NumberingSeriesData> */
final class NumberingSeriesType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label'      => 'invoice.series.name',
                'empty_data' => '',
            ])
            ->add('pattern', TextType::class, [
                'label'      => 'invoice.series.pattern',
                'help'       => 'invoice.series.pattern_help',
                'empty_data' => '',
                'attr'       => ['placeholder' => 'FV/{n}/{MM}/{YYYY}'],
            ])
            ->add('reset', EnumType::class, [
                'class'        => NumberingReset::class,
                'label'        => 'invoice.series.reset',
                'choice_label' => static fn (NumberingReset $reset): string => $reset->labelKey(),
            ])
            ->add('kind', EnumType::class, [
                'class'        => InvoiceKind::class,
                'label'        => 'invoice.series.kind',
                'required'     => false,
                'placeholder'  => 'invoice.series.kind_any',
                'choice_label' => static fn (InvoiceKind $kind): string => $kind->labelKey(),
            ])
            ->add('isDefault', CheckboxType::class, [
                'label'    => 'invoice.series.is_default',
                'required' => false,
            ])
            ->add('active', CheckboxType::class, [
                'label'    => 'invoice.series.active',
                'required' => false,
            ])
            ->add('save', SubmitType::class, [
                'label' => 'invoice.series.save',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class'         => NumberingSeriesData::class,
            'translation_domain' => 'invoice',
        ]);
    }
}
