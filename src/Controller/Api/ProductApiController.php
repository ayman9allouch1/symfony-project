<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

#[Route('/products')]
class ProductApiController extends AbstractController
{
    private $productRepository;
    private $categoryRepository;
    private $entityManager;
    private $serializer;
    private $validator;
    private $logger;

    public function __construct(
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        LoggerInterface $logger
    ) {
        $this->productRepository = $productRepository;
        $this->categoryRepository = $categoryRepository;
        $this->entityManager = $entityManager;
        $this->serializer = $serializer;
        $this->validator = $validator;
        $this->logger = $logger;
    }

    #[Route('', name: 'api_products_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        try {
            // Only get enabled products with enabled categories
            $products = $this->productRepository->createQueryBuilder('p')
                ->innerJoin('p.category', 'c')
                ->where('p.enabled = :enabled')
                ->andWhere('c.enabled = :enabled')
                ->setParameter('enabled', true)
                ->orderBy('p.name', 'ASC')
                ->getQuery()
                ->getResult();
            
            $productsData = [];
            foreach ($products as $product) {
                $category = $product->getCategory();
                
                $productsData[] = [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'description' => $product->getDescription(),
                    'price' => $product->getPrice(),
                    'stock' => $product->getStock(),
                    'sku' => $product->getSku(),
                    'image' => $product->getImage(),
                    'category' => [
                        'id' => $category->getId(),
                        'name' => $category->getName(),
                        'slug' => $category->getSlug()
                    ]
                ];
            }

            return $this->json([
                'success' => true,
                'products' => $productsData
            ]);
        } catch (\Exception $e) {
            $this->logger->critical('Critical error loading products: ' . $e->getMessage());
            return new JsonResponse([
                'error' => 'Failed to load products',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/category', name: 'api_products_by_category', methods: ['GET'])]
    public function getProductsByCategory(Request $request): JsonResponse
    {
        try {
            $categoryInput = $request->query->get('category');
            
            if (!$categoryInput) {
                return $this->json([
                    'success' => false,
                    'error' => 'Category is required'
                ], Response::HTTP_BAD_REQUEST);
            }

            // Normaliser l'entrée (enlever les espaces, convertir en minuscules)
            $normalizedInput = strtolower(trim($categoryInput));

            // First try to find by slug with enabled status
            $category = $this->categoryRepository->findOneBy([
                'slug' => $normalizedInput,
                'enabled' => true
            ]);

            // If not found by slug, try by name with enabled status
            if (!$category) {
                $category = $this->categoryRepository->findOneBy([
                    'name' => $normalizedInput,
                    'enabled' => true
                ]);
            }

            // If still not found, try partial matches with enabled status
            if (!$category) {
                $allCategories = $this->categoryRepository->findBy(['enabled' => true]);
                $matchedCategories = array_filter($allCategories, function($cat) use ($normalizedInput) {
                    return strpos(strtolower($cat->getName()), $normalizedInput) !== false ||
                           strpos(strtolower($cat->getSlug()), $normalizedInput) !== false;
                });

                $categoryDetails = array_map(function($cat) { 
                    return [
                        'slug' => $cat->getSlug(), 
                        'name' => $cat->getName(),
                        'id' => $cat->getId()
                    ]; 
                }, $allCategories);

                return $this->json([
                    'success' => false,
                    'error' => 'Category not found',
                    'details' => [
                        'searched_input' => $categoryInput,
                        'normalized_input' => $normalizedInput,
                        'existing_categories' => $categoryDetails,
                        'partial_matches' => array_map(function($cat) { 
                            return [
                                'slug' => $cat->getSlug(), 
                                'name' => $cat->getName()
                            ]; 
                        }, $matchedCategories)
                    ]
                ], Response::HTTP_NOT_FOUND);
            }

            // Get only enabled products for this category
            $products = $this->productRepository->createQueryBuilder('p')
                ->where('p.category = :category')
                ->andWhere('p.enabled = :enabled')
                ->setParameter('category', $category)
                ->setParameter('enabled', true)
                ->orderBy('p.name', 'ASC')
                ->getQuery()
                ->getResult();
                
            $productsData = [];

            foreach ($products as $product) {
                $productData = [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'description' => $product->getDescription(),
                    'price' => $product->getPrice(),
                    'stock' => $product->getStock(),
                    'sku' => $product->getSku(),
                    'image' => $product->getImage(),
                ];

                $productData['category'] = [
                    'id' => $category->getId(),
                    'name' => $category->getName(),
                    'slug' => $category->getSlug()
                ];

                $productsData[] = $productData;
            }

            return $this->json([
                'success' => true,
                'products' => $productsData
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Failed to load products by category',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/add-to-cart', name: 'api_add_to_cart', methods: ['POST'])]
    public function addToCart(Request $request): JsonResponse
    {
        try {
            // Récupérer les données JSON du corps de la requête
            $data = json_decode($request->getContent(), true);
            $productId = $data['productId'] ?? null;
            $quantity = $data['quantity'] ?? 1;

            if (!$productId) {
                return $this->json([
                    'success' => false,
                    'error' => 'Product ID is required'
                ], Response::HTTP_BAD_REQUEST);
            }

            $product = $this->productRepository->find($productId);

            if (!$product) {
                return $this->json([
                    'success' => false,
                    'error' => 'Product not found'
                ], Response::HTTP_NOT_FOUND);
            }

            // Vérifier si la quantité demandée est disponible
            if ($product->getStock() < $quantity) {
                return $this->json([
                    'success' => false,
                    'error' => 'Not enough stock available',
                    'availableStock' => $product->getStock()
                ], Response::HTTP_BAD_REQUEST);
            }

            // Récupérer le panier de la session
            $session = $request->getSession();
            $cart = $session->get('cart', []);

            // Ajouter ou mettre à jour le produit dans le panier
            if (isset($cart[$productId])) {
                $cart[$productId]['quantity'] += $quantity;
            } else {
                $cart[$productId] = [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'price' => $product->getPrice(),
                    'image' => $product->getImage(),
                    'quantity' => $quantity
                ];
            }

            // Sauvegarder le panier mis à jour dans la session
            $session->set('cart', $cart);

            // Calculer le total du panier
            $total = $this->calculateCartTotal($cart);

            return $this->json([
                'success' => true,
                'message' => 'Product added to cart',
                'cart' => [
                    'items' => $cart,
                    'total' => $total,
                    'itemCount' => count($cart)
                ]
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error('Error adding product to cart: ' . $e->getMessage());
            return $this->json([
                'success' => false,
                'error' => 'An error occurred while adding the product to cart',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('', name: 'api_products_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        try {
            $data = json_decode($request->getContent(), true);
            
            // Handle category
            if (!isset($data['category']['id'])) {
                return $this->json(['error' => 'Category is required'], Response::HTTP_BAD_REQUEST);
            }
            
            $category = $this->categoryRepository->find($data['category']['id']);
            if (!$category) {
                return $this->json(['error' => 'Category not found'], Response::HTTP_NOT_FOUND);
            }
            
            $product = new Product();
            $product->setName($data['name'] ?? '');
            $product->setDescription($data['description'] ?? '');
            $product->setPrice($data['price'] ?? 0);
            $product->setCategory($category);
            
            // Handle image upload would go here
            
            $errors = $this->validator->validate($product);
            if (count($errors) > 0) {
                return $this->json($errors, Response::HTTP_BAD_REQUEST);
            }
            
            $this->entityManager->persist($product);
            $this->entityManager->flush();
            
            $responseData = $this->serializer->serialize($product, 'json', ['groups' => 'product:read']);
            return new JsonResponse($responseData, Response::HTTP_CREATED, [], true);
            
        } catch (\Exception $e) {
            return $this->json(
                ['error' => 'Invalid data provided: ' . $e->getMessage()], 
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    #[Route('/{id}', name: 'api_products_show', methods: ['GET'])]
    public function show(Product $product): JsonResponse
    {
        $data = $this->serializer->serialize($product, 'json', ['groups' => 'product:read']);
        return new JsonResponse($data, Response::HTTP_OK, [], true);
    }

    #[Route('/{id}', name: 'api_products_update', methods: ['PUT'])]
    public function update(Product $product, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        try {
            $data = json_decode($request->getContent(), true);
            
            if (isset($data['name'])) {
                $product->setName($data['name']);
            }
            
            if (isset($data['description'])) {
                $product->setDescription($data['description']);
            }
            
            if (isset($data['price'])) {
                $product->setPrice($data['price']);
            }
            
            if (isset($data['category']['id'])) {
                $category = $this->categoryRepository->find($data['category']['id']);
                if ($category) {
                    $product->setCategory($category);
                }
            }
            
            $errors = $this->validator->validate($product);
            if (count($errors) > 0) {
                return $this->json($errors, Response::HTTP_BAD_REQUEST);
            }
            
            $this->entityManager->flush();
            
            $responseData = $this->serializer->serialize($product, 'json', ['groups' => 'product:read']);
            return new JsonResponse($responseData, Response::HTTP_OK, [], true);
            
        } catch (\Exception $e) {
            return $this->json(
                ['error' => 'Invalid data provided'], 
                Response::HTTP_BAD_REQUEST
            );
        }
    }

    #[Route('/{id}', name: 'api_products_delete', methods: ['DELETE'])]
    public function delete(Product $product): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $this->entityManager->remove($product);
        $this->entityManager->flush();
        
        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/cart', name: 'api_cart_get', methods: ['GET'])]
    public function getCart(Request $request): JsonResponse
    {
        try {
            // Récupérer le panier de la session
            $session = $request->getSession();
            $cart = $session->get('cart', []);
            
            // Calculer le total du panier
            $total = $this->calculateCartTotal($cart);
            
            return $this->json([
                'success' => true,
                'cart' => [
                    'items' => $cart,
                    'total' => $total,
                    'itemCount' => count($cart)
                ]
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error('Error retrieving cart: ' . $e->getMessage());
            return $this->json([
                'success' => false,
                'error' => 'An error occurred while retrieving the cart',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/cart/update', name: 'api_cart_update', methods: ['POST'])]
    public function updateCart(Request $request): JsonResponse
    {
        try {
            // Récupérer les données JSON du corps de la requête
            $data = json_decode($request->getContent(), true);
            $productId = $data['productId'] ?? null;
            $quantity = $data['quantity'] ?? 0;
            
            if (!$productId) {
                return $this->json([
                    'success' => false,
                    'error' => 'Product ID is required'
                ], Response::HTTP_BAD_REQUEST);
            }
            
            // Récupérer le panier de la session
            $session = $request->getSession();
            $cart = $session->get('cart', []);
            
            // Vérifier si le produit existe dans le panier
            if (!isset($cart[$productId])) {
                return $this->json([
                    'success' => false,
                    'error' => 'Product not found in cart'
                ], Response::HTTP_NOT_FOUND);
            }
            
            // Si la quantité est 0, supprimer le produit du panier
            if ($quantity <= 0) {
                unset($cart[$productId]);
            } else {
                // Vérifier le stock disponible
                $product = $this->productRepository->find($productId);
                if (!$product) {
                    return $this->json([
                        'success' => false,
                        'error' => 'Product not found in database'
                    ], Response::HTTP_NOT_FOUND);
                }
                
                if ($product->getStock() < $quantity) {
                    return $this->json([
                        'success' => false,
                        'error' => 'Not enough stock available',
                        'availableStock' => $product->getStock()
                    ], Response::HTTP_BAD_REQUEST);
                }
                
                // Mettre à jour la quantité
                $cart[$productId]['quantity'] = $quantity;
            }
            
            // Sauvegarder le panier mis à jour dans la session
            $session->set('cart', $cart);
            
            // Calculer le total du panier
            $total = $this->calculateCartTotal($cart);
            
            return $this->json([
                'success' => true,
                'message' => 'Cart updated successfully',
                'cart' => [
                    'items' => $cart,
                    'total' => $total,
                    'itemCount' => count($cart)
                ]
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error('Error updating cart: ' . $e->getMessage());
            return $this->json([
                'success' => false,
                'error' => 'An error occurred while updating the cart',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/cart/remove', name: 'api_cart_remove', methods: ['POST'])]
    public function removeFromCart(Request $request): JsonResponse
    {
        try {
            // Récupérer les données JSON du corps de la requête
            $data = json_decode($request->getContent(), true);
            $productId = $data['productId'] ?? null;
            
            if (!$productId) {
                return $this->json([
                    'success' => false,
                    'error' => 'Product ID is required'
                ], Response::HTTP_BAD_REQUEST);
            }
            
            // Récupérer le panier de la session
            $session = $request->getSession();
            $cart = $session->get('cart', []);
            
            // Vérifier si le produit existe dans le panier
            if (!isset($cart[$productId])) {
                return $this->json([
                    'success' => false,
                    'error' => 'Product not found in cart'
                ], Response::HTTP_NOT_FOUND);
            }
            
            // Supprimer le produit du panier
            unset($cart[$productId]);
            
            // Sauvegarder le panier mis à jour dans la session
            $session->set('cart', $cart);
            
            // Calculer le total du panier
            $total = $this->calculateCartTotal($cart);
            
            return $this->json([
                'success' => true,
                'message' => 'Product removed from cart',
                'cart' => [
                    'items' => $cart,
                    'total' => $total,
                    'itemCount' => count($cart)
                ]
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error('Error removing product from cart: ' . $e->getMessage());
            return $this->json([
                'success' => false,
                'error' => 'An error occurred while removing the product from cart',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/cart/clear', name: 'api_cart_clear', methods: ['POST'])]
    public function clearCart(Request $request): JsonResponse
    {
        try {
            // Vider le panier de la session
            $session = $request->getSession();
            $session->remove('cart');
            
            return $this->json([
                'success' => true,
                'message' => 'Cart cleared successfully',
                'cart' => [
                    'items' => [],
                    'total' => 0,
                    'itemCount' => 0
                ]
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            $this->logger->error('Error clearing cart: ' . $e->getMessage());
            return $this->json([
                'success' => false,
                'error' => 'An error occurred while clearing the cart',
                'details' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Calcule le total du panier
     *
     * @param array $cart Le panier contenant les produits
     * @return float Le total du panier
     */
    private function calculateCartTotal(array $cart): float
    {
        $total = 0;
        
        foreach ($cart as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        return $total;
    }
}
