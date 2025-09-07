<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

class DuplicateProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('newName', TextType::class, [
                'label' => 'New Product Name',
                'data' => $options['original_name'] . ' (Copy)',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter a name for the duplicated product',
                ],
                'label_attr' => [
                    'class' => 'form-label',
                ],
            ])
            ->add('duplicateImage', CheckboxType::class, [
                'label' => 'Duplicate product image',
                'required' => false,
                'data' => true,
                'attr' => [
                    'class' => 'form-check-input',
                ],
                'label_attr' => [
                    'class' => 'form-check-label',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'original_name' => 'Product',
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id'   => 'duplicate_product',
        ]);
    }
}
