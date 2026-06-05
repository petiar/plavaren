<?php

namespace App\Form;

use App\Entity\SpecialHours;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SpecialHoursType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date', DateType::class, [
                'label'  => 'Dátum',
                'widget' => 'single_text',
            ])
            ->add('closed', CheckboxType::class, [
                'label'    => 'Zatvorené (celý deň)',
                'required' => false,
            ])
            ->add('openFrom', TimeType::class, [
                'label'    => 'Otvorené od',
                'widget'   => 'single_text',
                'required' => false,
            ])
            ->add('openTo', TimeType::class, [
                'label'    => 'Otvorené do',
                'widget'   => 'single_text',
                'required' => false,
            ])
            ->add('reason', TextType::class, [
                'label'    => 'Dôvod',
                'required' => false,
                'attr'     => ['placeholder' => 'napr. Štátny sviatok, Sanitárny deň…'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => SpecialHours::class]);
    }
}