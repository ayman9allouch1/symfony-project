<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/toggle')]
class ToggleController extends AbstractController
{
    #[Route('/product/{id}', name: 'admin_toggle_product', methods: ['POST'])]
    public function toggleProduct(Product $product, EntityManagerInterface $entityManager, Request $request): JsonResponse
    {
        // Check if the request is AJAX
        if (!$request->isXmlHttpRequest()) {
            return $this->json(['error' => 'Invalid request'], 400);
        }

        // Get JSON data from request
        $data = json_decode($request->getContent(), true);
        
        if (!isset($data['enabled'])) {
            return $this->json(['error' => 'Missing enabled parameter'], 400);
        }

        // Update the enabled status
        $product->setEnabled((bool)$data['enabled']);
        $entityManager->flush();

        return $this->json([
            'id' => $product->getId(),
            'enabled' => $product->isEnabled(),
            'message' => 'Product status updated successfully.'
        ]);
    }

    #[Route('/category/{id}', name: 'admin_toggle_category', methods: ['POST'])]
    public function toggleCategory(Category $category, EntityManagerInterface $entityManager, Request $request): JsonResponse
    {
        // Check if the request is AJAX
        if (!$request->isXmlHttpRequest()) {
            return $this->json(['error' => 'Invalid request'], 400);
        }

        // Get JSON data from request
        $data = json_decode($request->getContent(), true);
        
        if (!isset($data['enabled'])) {
            return $this->json(['error' => 'Missing enabled parameter'], 400);
        }

        $newStatus = (bool)$data['enabled'];
        
        // If trying to disable a category, check for enabled products
        if ($category->isEnabled() && !$newStatus && $this->hasEnabledProducts($category, $entityManager)) {
            return $this->json([
                'error' => 'Cannot disable a category with enabled products. Please disable or move the products first.',
                'id' => $category->getId(),
                'enabled' => true // Keep it enabled
            ], 400);
        }

        // Update the enabled status
        $category->setEnabled($newStatus);
        $entityManager->flush();

        return $this->json([
            'id' => $category->getId(),
            'enabled' => $category->isEnabled(),
            'message' => 'Category status updated successfully.'
        ]);
    }

    private function hasEnabledProducts(Category $category, EntityManagerInterface $entityManager): bool
    {
        $enabledProductsCount = $entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from('App\Entity\Product', 'p')
            ->where('p.category = :category')
            ->andWhere('p.enabled = :enabled')
            ->setParameter('category', $category)
            ->setParameter('enabled', true)
            ->getQuery()
            ->getSingleScalarResult();

        return $enabledProductsCount > 0;
    }
}
