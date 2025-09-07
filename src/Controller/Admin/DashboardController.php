<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use App\Form\CategoryType;
use App\Form\ProductType;
use App\Repository\CategoryRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/admin")
 * @IsGranted("ROLE_ADMIN")
 */
class DashboardController extends AbstractController
{
    /**
     * @Route("/", name="admin_dashboard")
     */
    public function index(
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        UserRepository $userRepository,
        OrderRepository $orderRepository
    ): Response {
        $stats = [
            'products' => [
                'count' => $productRepository->count([]),
                'lowStock' => $productRepository->findLowStock(5),
            ],
            'categories' => [
                'count' => $categoryRepository->count([]),
            ],
            'users' => [
                'count' => $userRepository->count([]),
                'new' => $userRepository->findBy([], ['id' => 'DESC'], 5), // Utilisation de id au lieu de createdAt
            ],
            'orders' => [
                'count' => $orderRepository->count([]),
                'paid_count' => $orderRepository->count(['status' => 'paid']),
                'recent' => $orderRepository->findBy([], ['id' => 'DESC'], 5),
                'recent_paid' => $orderRepository->findBy(['status' => 'paid'], ['id' => 'DESC'], 10),
            ],
        ];

        return $this->render('admin/dashboard/index.html.twig', [
            'stats' => $stats,
        ]);
    }

    #[Route('/categories', name: 'admin_categories')]
    public function categories(CategoryRepository $categoryRepository): Response
    {
        return $this->render('admin/dashboard/categories.html.twig', [
            'categories' => $categoryRepository->findAll(),
        ]);
    }

    #[Route('/categories/new', name: 'admin_category_new')]
    public function newCategory(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();

            $this->addFlash('success', 'Category created successfully');
            return $this->redirectToRoute('admin_categories');
        }

        return $this->render('admin/dashboard/category_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'New Category'
        ]);
    }

    #[Route('/products', name: 'admin_products')]
    public function products(ProductRepository $productRepository): Response
    {
        return $this->render('admin/dashboard/products.html.twig', [
            'products' => $productRepository->findAll(),
        ]);
    }

    #[Route('/products/new', name: 'admin_product_new')]
    public function newProduct(Request $request, EntityManagerInterface $entityManager): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($product);
            $entityManager->flush();

            $this->addFlash('success', 'Product created successfully');
            return $this->redirectToRoute('admin_products');
        }

        return $this->render('admin/dashboard/product_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'New Product'
        ]);
    }
}
