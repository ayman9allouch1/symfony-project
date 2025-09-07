<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Entity\Category;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class ProductsController extends AbstractController
{
    #[Route('/products', name: 'api_products', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function getProducts(): JsonResponse
    {
        try {
            $entityManager = $this->getDoctrine()->getManager();
            $products = $entityManager->getRepository(Product::class)->findAll();

            $productsData = [];
            foreach ($products as $product) {
                $productsData[] = [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'description' => $product->getDescription(),
                    'price' => $product->getPrice(),
                    'stock' => $product->getStock(),
                    'category' => [
                        'id' => $product->getCategory()->getId(),
                        'name' => $product->getCategory()->getName(),
                        'description' => $product->getCategory()->getDescription()
                    ]
                ];
            }

            return $this->json([
                'success' => true,
                'products' => $productsData
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Failed to load products: ' . $e->getMessage()
            ], 500, [], true);
        }
    }
}
