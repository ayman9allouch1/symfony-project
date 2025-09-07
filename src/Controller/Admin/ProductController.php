<?php

namespace App\Controller\Admin;

use App\Entity\OrderItem;
use App\Entity\Product;
use App\Form\ProductType;
use App\Form\DuplicateProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

#[Route('/admin/products')]
#[IsGranted('ROLE_ADMIN')]
class ProductController extends AbstractController
{
    #[Route('/', name: 'admin_products_index', methods: ['GET'])]
    public function index(ProductRepository $productRepository, Request $request): Response
    {
        $status = $request->query->get('status', 'all');
        
        // In admin, we can show all products or filter by status
        if ($status === 'enabled') {
            $products = $productRepository->findBy(['enabled' => true], ['name' => 'ASC']);
        } elseif ($status === 'disabled') {
            $products = $productRepository->findBy(['enabled' => false], ['name' => 'ASC']);
        } else {
            $products = $productRepository->findBy([], ['name' => 'ASC']);
        }
        
        return $this->render('admin/product/index.html.twig', [
            'products' => $products,
            'current_status' => $status,
        ]);
    }

    #[Route('/new', name: 'admin_products_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $product = new Product();
        // Set default enabled status to true for new products
        $product->setEnabled(true);
        
        // Create form with the category query builder that only shows enabled categories
        $form = $this->createForm(ProductType::class, $product, [
            'enabled_categories_only' => true
        ]);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // VichUploaderBundle will handle the file upload automatically
            // We just need to persist the entity
            
            $entityManager->persist($product);
            $entityManager->flush();

            $this->addFlash('success', 'Product created successfully');
            return $this->redirectToRoute('admin_products_index');
        } else {
            $this->addFlash('error', 'Form validation failed');
        }

        return $this->render('admin/product/new.html.twig', [
            'product' => $product,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_products_show', methods: ['GET'])]
    public function show(Product $product): Response
    {
        return $this->render('admin/product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_products_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProductType::class, $product, [
            'enabled_categories_only' => false // In edit mode, show all categories including disabled ones
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Product updated successfully');
            return $this->redirectToRoute('admin_products_index');
        }

        // Create the duplicate form
        $duplicateForm = $this->createForm(DuplicateProductType::class, null, [
            'action' => $this->generateUrl('admin_products_duplicate', ['id' => $product->getId()]),
            'original_name' => $product->getName(),
        ]);

        return $this->render('admin/product/edit.html.twig', [
            'product' => $product,
            'form' => $form->createView(),
            'duplicateForm' => $duplicateForm->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_products_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$product->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token');
            return $this->redirectToRoute('admin_products_index');
        }

        // Check if product is referenced in any orders
        $orderItemRepository = $entityManager->getRepository(OrderItem::class);
        $orderItems = $orderItemRepository->findBy(['product' => $product]);
        
        if (count($orderItems) > 0) {
            $this->addFlash('error', 'Cannot delete this product because it is referenced in existing orders. You can deactivate it instead.');
            return $this->redirectToRoute('admin_products_edit', ['id' => $product->getId()]);
        }

        try {
            // Store the product ID for reference after deletion
            $productId = $product->getId();
            
            // Delete image file if exists
            if ($product->getImageName()) {
                $imagePath = $this->getParameter('product_images_directory').'/'.$product->getImageName();
                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }
            
            // First, remove the product from any order items
            $orderItems = $orderItemRepository->findBy(['product' => $product]);
            foreach ($orderItems as $orderItem) {
                $entityManager->remove($orderItem);
            }
            
            // Then remove the product itself
            $entityManager->remove($product);
            $entityManager->flush();
            
            // Add a simple success message without any references to the deleted product
            $this->addFlash('success', 'Product has been deleted successfully.');
            
            // Clear the entity manager to prevent any detached entity issues
            $entityManager->clear();
            
            return $this->redirectToRoute('admin_products_index');
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'An error occurred while deleting the product.');
            
            // Log the full error for debugging
            error_log('Error deleting product: ' . $e->getMessage());
            error_log($e->getTraceAsString());
            
            return $this->redirectToRoute('admin_products_edit', ['id' => $product->getId()]);
        }
    }

    /**
     * Duplicate a product
     */
    #[Route('/{id}/duplicate', name: 'admin_products_duplicate', methods: ['GET', 'POST'])]
    public function duplicate(Request $request, Product $originalProduct, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(DuplicateProductType::class, null, [
            'original_name' => $originalProduct->getName(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            
            // Create a new product with the same properties
            $newProduct = clone $originalProduct;
            $newProduct->setName($data['newName']);
            $newProduct->setSku($originalProduct->getSku() . '-copy');
            $newProduct->setCreatedAt(new \DateTimeImmutable());
            $newProduct->setUpdatedAtValue(); // Utilise la méthode PreUpdate
            
            // Handle image duplication if requested
            if ($data['duplicateImage'] && $originalProduct->getImage()) {
                $originalImage = $originalProduct->getImage();
                $extension = pathinfo($originalImage, PATHINFO_EXTENSION);
                $newFilename = uniqid('', true).'.'.$extension;
                
                $originalPath = $this->getParameter('product_images_directory').'/'.$originalImage;
                $newPath = $this->getParameter('product_images_directory').'/'.$newFilename;
                
                try {
                    if (file_exists($originalPath)) {
                        copy($originalPath, $newPath);
                        $newProduct->setImage($newFilename);
                    }
                } catch (FileException $e) {
                    // Log error but continue without image
                    $this->addFlash('warning', 'Could not duplicate the product image.');
                }
            } else {
                $newProduct->setImage(null);
            }
            
            $entityManager->persist($newProduct);
            $entityManager->flush();
            
            $this->addFlash('success', 'Product duplicated successfully!');
            return $this->redirectToRoute('admin_products_edit', ['id' => $newProduct->getId()]);
        }

        // If it's an AJAX request, return the form HTML
        if ($request->isXmlHttpRequest()) {
            return $this->render('admin/product/_duplicate_modal.html.twig', [
                'form' => $form->createView(),
                'product' => $originalProduct,
            ]);
        }

        // For non-AJAX requests, render the edit template with the form
        return $this->render('admin/product/edit.html.twig', [
            'product' => $originalProduct,
            'form' => $this->createForm(ProductType::class, $originalProduct)->createView(),
            'duplicateForm' => $form->createView(),
        ]);
    }
}
