<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Entity\Category;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class ProductController extends AbstractController
{
    #[Route('/api/products', name: 'api_products', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function getProducts(): JsonResponse
    {
        try {
            $entityManager = $this->getDoctrine()->getManager();
            $products = $entityManager->getRepository(Product::class)->findAll();

            $productsData = [];
            foreach ($products as $product) {
                $uploaderHelper = $this->container->get(UploaderHelper::class);
                $imagePath = $uploaderHelper->asset($product, 'imageFile');
                // Get just the image name without the path
                $imagePath = $imagePath ? basename($imagePath) : 'placeholder.jpg';
                $productsData[] = [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'description' => $product->getDescription(),
                    'price' => $product->getPrice(),
                    'stock' => $product->getStock(),
                    'image' => $imagePath,
                    'category' => [
                        'id' => $product->getCategory()->getId(),
                        'name' => $product->getCategory()->getName(),
                        'description' => $product->getCategory()->getDescription()
                    ]
                ];
            }

            return new JsonResponse([
                'success' => true,
                'products' => $productsData
            ], 200, [], true);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Failed to load products: ' . $e->getMessage()
            ], 500, [], true);
        }
    }

    #[Route('/api/categories', name: 'api_categories', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function getCategories(): JsonResponse
    {
        $categories = $this->getDoctrine()
            ->getRepository(Category::class)
            ->findAll();

        $categoriesData = [];
        foreach ($categories as $category) {
            $categoriesData[] = [
                'id' => $category->getId(),
                'name' => $category->getName(),
                'description' => $category->getDescription()
            ];
        }

        return $this->json($categoriesData);
    }
}
