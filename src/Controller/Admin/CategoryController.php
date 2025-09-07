<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\OrderItem;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/categories')]
#[IsGranted('ROLE_ADMIN')]
class CategoryController extends AbstractController
{
    #[Route('/', name: 'admin_categories_index', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository): Response
    {
        return $this->render('admin/category/index.html.twig', [
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'admin_categories_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        // Set default enabled status to true for new categories
        $category->setEnabled(true);
        
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();

            $this->addFlash('success', 'Category created successfully');
            return $this->redirectToRoute('admin_categories_index');
        }

        return $this->render('admin/category/new.html.twig', [
            'category' => $category,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_categories_show', methods: ['GET'])]
    public function show(Category $category): Response
    {
        return $this->render('admin/category/show.html.twig', [
            'category' => $category,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_categories_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Category updated successfully');
            return $this->redirectToRoute('admin_categories_index');
        }

        return $this->render('admin/category/edit.html.twig', [
            'category' => $category,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_categories_delete', methods: ['POST'])]
    public function delete(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$category->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token');
            return $this->redirectToRoute('admin_categories_index');
        }

        // Check if category has any products
        $products = $category->getProducts();
        
        // Check if there are any enabled products in this category
        $hasEnabledProducts = false;
        foreach ($products as $product) {
            if ($product->isEnabled()) {
                $hasEnabledProducts = true;
                break;
            }
        }
        
        if (count($products) > 0) {
            if ($hasEnabledProducts) {
                $this->addFlash('error', 'Cannot delete category because it contains enabled products. Please disable or reassign all products before deleting the category.');
            } else {
                $this->addFlash('error', 'Cannot delete category because it contains products. Please remove or reassign all products before deleting the category.');
            }
            return $this->redirectToRoute('admin_categories_edit', ['id' => $category->getId()]);
        }

        try {
            // If no products, safe to delete the category
            $entityManager->remove($category);
            $entityManager->flush();
            
            $this->addFlash('success', 'Category has been deleted successfully');
        } catch (\Exception $e) {
            $this->addFlash('error', 'An error occurred while deleting the category: ' . $e->getMessage());
            
            // Log the error for debugging
            error_log('Error deleting category: ' . $e->getMessage());
            error_log($e->getTraceAsString());
        }

        return $this->redirectToRoute('admin_categories_index');
    }
}
