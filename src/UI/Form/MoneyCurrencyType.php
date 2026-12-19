<?php

declare(strict_types=1);

namespace App\UI\Form;

use App\Domain\Invoicing\Port\InvoicingDefaultsInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<mixed> */
final class MoneyCurrencyType extends AbstractType
{
    public function __construct(private readonly InvoicingDefaultsInterface $defaults)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('amount', MoneyType::class, [
                'label'    => false,
                'required' => $options['required'],
                'currency' => false,
                'scale'    => 2,
                'attr'     => ['placeholder' => '0.00', 'step' => '0.01'],
            ])
            ->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
                $data       = $event->getData();
                $current    = is_array($data) && is_string($data['currency'] ?? null) ? [$data['currency']] : [];
                $currencies = array_unique([...$this->defaults->currencies(), ...$current]);

                $event->getForm()->add('currency', ChoiceType::class, [
                    'label'   => false,
                    'choices' => array_combine($currencies, $currencies),
                ]);
            });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}
