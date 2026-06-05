<?php

namespace App\Form;

use App\Entity\NewsPost;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class NewsPostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Nadpis'])
            ->add('content', TextareaType::class, [
                'label'    => 'Obsah',
                'required' => false,
                'attr'     => ['rows' => 10],
            ])
            ->add('imageFile', FileType::class, [
                'label'       => 'Obrázok',
                'mapped'      => false,
                'required'    => false,
                'constraints' => [
                    new File(
                        maxSize: '5M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                        mimeTypesMessage: 'Prosím nahrajte platný obrázok (JPG, PNG, WebP, GIF).',
                    ),
                ],
            ])
            ->add('published', CheckboxType::class, [
                'label'    => 'Publikovaný',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => NewsPost::class]);
    }
}