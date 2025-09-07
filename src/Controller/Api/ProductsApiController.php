<?php

namespace App\Controller\Api;

use App\Entity\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class ProductsApiController extends AbstractController
{
    #[Route('/api/products', name: 'api_products', methods: ['GET'])]
    public function getProducts(): JsonResponse
    {
        try {
            $entityManager = $this->getDoctrine()->getManager();
            $products = $entityManager->getRepository(Product::class)->findAll();

            if (!$products) {
                throw new \Exception('No products found');
            }

            $productsData = [];
            foreach ($products as $product) {
                $category = $product->getCategory();
                if (!$category) {
                    throw new \Exception('Product missing category');
                }

                $productsData[] = [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'description' => $product->getDescription(),
                    'price' => $product->getPrice(),
                    'stock' => $product->getStock(),
                    'category' => [
                        'id' => $category->getId(),
                        'name' => $category->getName(),
                        'description' => $category->getDescription()
                    ]
                ];
            }

            return $this->json([
                'success' => true,
                'products' => $productsData
            ], 200);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => 'Failed to load products: ' . $e->getMessage()
            ], 500);
        }
    }
}
