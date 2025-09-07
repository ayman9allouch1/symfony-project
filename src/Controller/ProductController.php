<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProductController extends AbstractController
{
    #[Route('/products', name: 'app_products')]
    public function index(ProductRepository $productRepository, CategoryRepository $categoryRepository, Request $request): Response
    {
        // Get selected categories from query parameters
        $selectedCategories = $request->query->all('categories') ?: [];
        
        // Always filter out disabled products and categories
        if (!empty($selectedCategories[0])) {
            // Only include enabled categories that are selected
            $enabledCategories = $categoryRepository->findBy([
                'id' => $selectedCategories,
                'enabled' => true
            ]);
            
            // Get enabled category IDs
            $enabledCategoryIds = array_map(function($cat) { 
                return $cat->getId(); 
            }, $enabledCategories);
            
            // Get products from enabled categories that are also enabled
            $products = $productRepository->findEnabledByCategories($enabledCategoryIds);
            
            // Update selected categories to only include enabled ones
            $selectedCategories = $enabledCategoryIds;
        } else {
            // Get all enabled products with their enabled categories
            $products = $productRepository->createQueryBuilder('p')
                ->innerJoin('p.category', 'c')
                ->where('p.enabled = :enabled')
                ->andWhere('c.enabled = :enabled')
                ->setParameter('enabled', true)
                ->orderBy('p.name', 'ASC')
                ->getQuery()
                ->getResult();
        }
        
        // Get all enabled categories for the filter
        $categories = $categoryRepository->findBy(['enabled' => true], ['name' => 'ASC']);

        return $this->render('products.html.twig', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategories' => $selectedCategories,
            'uploadDir' => '/uploads/products/'
        ]);
    }
    
    #[Route('/products-simple', name: 'app_products_simple')]
    public function simpleView(ProductRepository $productRepository): Response
    {
        // Get all enabled products
        $products = $productRepository->findEnabled();

        return $this->render('products/products_simple.html.twig', [
            'products' => $products
        ]);
    }
}
