<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Category;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;
use Vich\UploaderBundle\Form\Type\VichImageType;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Debug: Check if we have an existing product
        $product = $builder->getData();
        if ($product instanceof Product) {
            error_log('ProductType: Existing product ID: ' . $product->getId());
            error_log('ProductType: Existing image: ' . ($product->getImage() ?? 'null'));
        } else {
            error_log('ProductType: Creating new product');
        }
        
        $enabledCategoriesOnly = $options['enabled_categories_only'] ?? false;
        
        $builder
            ->add('name', TextType::class, [
                'label' => 'Product Name',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter product name'
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 3,
                    'placeholder' => 'Enter product description'
                ]
            ])
            ->add('price', NumberType::class, [
                'label' => 'Price',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter price',
                    'step' => '0.01'
                ]
            ])
            ->add('stock', NumberType::class, [
                'label' => 'Stock',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter stock quantity (optional)',
                    'min' => 0
                ]
            ])
            ->add('imageFile', VichImageType::class, [
                'label' => 'Product Image',
                'required' => false,
                'allow_delete' => true,
                'delete_label' => 'Delete image',
                'download_label' => false,
                'download_uri' => false,
                'image_uri' => true,
                'attr' => [
                    'class' => 'form-control'
                ]
            ])
            ->add('sku', TextType::class, [
                'label' => 'SKU',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'Enter SKU (optional)'
                ]
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Category',
                'query_builder' => function (\App\Repository\CategoryRepository $categoryRepository) use ($enabledCategoriesOnly) {
                    $qb = $categoryRepository->createQueryBuilder('c');
                    if ($enabledCategoriesOnly) {
                        $qb->where('c.enabled = :enabled')
                           ->setParameter('enabled', true);
                    }
                    return $qb->orderBy('c.name', 'ASC');
                },
                'attr' => [
                    'class' => 'form-select'
                ]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
            'allow_extra_fields' => true,
            'enabled_categories_only' => false, // Default to false to show all categories in admin
        ]);
        
        $resolver->setAllowedTypes('enabled_categories_only', 'bool');
    }
}
