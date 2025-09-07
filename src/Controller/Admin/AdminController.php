<?php

namespace App\Controller\Admin;

use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('', name: 'admin_dashboard')]
    public function dashboard(
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        UserRepository $userRepository
    ): Response {
        $stats = [
            'products' => [
                'count' => $productRepository->count([]),
                'recent' => $productRepository->findBy([], ['id' => 'DESC'], 5), // Utilisation de id au lieu de createdAt
            ],
            'categories' => [
                'count' => $categoryRepository->count([]),
            ],
            'users' => [
                'count' => $userRepository->count([]),
                'new' => $userRepository->findBy([], ['id' => 'DESC'], 5), // Utilisation de id au lieu de createdAt
            ],
        ];

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
        ]);
    }
}
