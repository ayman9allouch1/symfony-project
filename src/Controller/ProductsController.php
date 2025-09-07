<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProductsController extends AbstractController
{
    #[Route(['/', '/products'], name: 'app_products')]
    public function index(ProductRepository $productRepository, CategoryRepository $categoryRepository, Request $request): Response
    {
        $selectedCategories = $request->query->all('categories') ?: [];
        
        // Only include enabled categories
        $categories = $categoryRepository->findBy(['enabled' => true], ['name' => 'ASC']);
        
        if (!empty($selectedCategories)) {
            // Only include selected categories that are enabled
            $enabledCategories = $categoryRepository->findBy([
                'id' => $selectedCategories,
                'enabled' => true
            ]);
            
            $enabledCategoryIds = array_map(function($cat) { 
                return $cat->getId(); 
            }, $enabledCategories);
            
            if (!empty($enabledCategoryIds)) {
                $products = $productRepository->findEnabledByCategories($enabledCategoryIds);
                $selectedCategories = $enabledCategoryIds; // Update selected categories to only include enabled ones
            } else {
                $products = [];
            }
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
        
        return $this->render('products.html.twig', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategories' => $selectedCategories,
            'uploadDir' => '/uploads/products/'
        ]);
    }
}
