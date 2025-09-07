<?php

namespace App\Form;

use App\Entity\Category;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

class CategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Category Name',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter category name',
                    'data-slug-target' => 'input',
                    'autofocus' => true
                ],
                'help' => 'The name is how it appears on your site.',
                'help_attr' => ['class' => 'form-text text-muted']
            ])
            ->add('slug', TextType::class, [
                'label' => 'URL Slug',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'auto-generated-slug',
                    'data-slug-target' => 'output'
                ],
                'help' => 'The "slug" is the URL-friendly version of the name. It is usually all lowercase and contains only letters, numbers, and hyphens.',
                'help_attr' => ['class' => 'form-text text-muted'],
                'help_html' => true
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 4,
                    'placeholder' => 'Enter a description for this category (optional)'
                ],
                'help' => 'The description is not prominent by default; however, some themes may show it.',
                'help_attr' => ['class' => 'form-text text-muted']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Category::class,
        ]);
    }
}
