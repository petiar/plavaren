<?php

namespace App\Form;

use App\Entity\PriceItem;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PriceItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('description', TextType::class, [
                'label' => 'Popis',
                'attr'  => ['placeholder' => 'napr. Jednorázový vstup – dospelí'],
            ])
            ->add('note', TextareaType::class, [
                'label'    => 'Poznámka / vysvetlivka',
                'required' => false,
                'attr'     => ['rows' => 2, 'placeholder' => 'napr. platí pre deti do 15 rokov'],
            ])
            ->add('price', MoneyType::class, [
                'label'    => 'Cena',
                'currency' => 'EUR',
                'divisor'  => 1,
            ])
            ->add('sortOrder', IntegerType::class, [
                'label' => 'Poradie',
                'attr'  => ['min' => 0],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => PriceItem::class]);
    }
}