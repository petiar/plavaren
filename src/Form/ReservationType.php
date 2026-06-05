<?php

namespace App\Form;

use App\Entity\Institution;
use App\Entity\Reservation;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date', DateType::class, [
                'label'  => 'Dátum',
                'widget' => 'single_text',
            ])
            ->add('timeFrom', TimeType::class, [
                'label'  => 'Čas od',
                'widget' => 'single_text',
            ])
            ->add('timeTo', TimeType::class, [
                'label'  => 'Čas do',
                'widget' => 'single_text',
            ])
            ->add('laneCount', IntegerType::class, [
                'label'       => 'Počet dráh',
                'constraints' => [
                    new NotBlank(),
                    new Range(min: 1, max: 6),
                ],
                'attr' => ['min' => 1, 'max' => 6],
            ])
            ->add('institution', EntityType::class, [
                'label'        => 'Inštitúcia',
                'class'        => Institution::class,
                'choice_label' => 'name',
            ])
            ->add('note', TextareaType::class, [
                'label'    => 'Poznámka',
                'required' => false,
                'attr'     => ['rows' => 3],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
    }
}