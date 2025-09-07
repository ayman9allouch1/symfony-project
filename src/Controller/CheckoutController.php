<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Service\EmailService;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe as StripeSDK;

class CheckoutController extends AbstractController
{

    private $entityManager;
    private $session;
    private $security;
    private $stripeService;
    private $csrfTokenManager;
    private $emailService;
    private $productRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        SessionInterface $session,
        Security $security,
        StripeService $stripeService,
        ProductRepository $productRepository,
        CsrfTokenManagerInterface $csrfTokenManager = null,
        EmailService $emailService = null
    ) {
        $this->entityManager = $entityManager;
        $this->session = $session;
        $this->security = $security;
        $this->stripeService = $stripeService;
        $this->productRepository = $productRepository;
        $this->csrfTokenManager = $csrfTokenManager;
        $this->emailService = $emailService;
    }

    /**
     * @Route("/checkout", name="app_checkout")
     */
    public function index(): Response
    {
        // Récupérer le panier depuis la session
        $cart = $this->session->get('cart', []);
        
        // Si le panier est vide, rediriger vers la page du panier
        if (empty($cart)) {
            $this->addFlash('warning', 'Votre panier est vide');
            return $this->redirectToRoute('cart_view');
        }
        
        // Calculer le total du panier
        $total = 0;
        foreach ($cart as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        return $this->render('checkout/index.html.twig', [
            'cart' => $cart,
            'total' => $total * 100, // Multiplier par 100 pour Stripe (centimes)
            'stripe_public_key' => $_ENV['STRIPE_PUBLIC_KEY'],
        ]);
    }

    /**
     * @Route("/checkout/create-session", name="app_checkout_create_session", methods={"POST"})
     */
    public function createCheckoutSession(Request $request): JsonResponse
    {
        // Décoder les données JSON de la requête
        $data = json_decode($request->getContent(), true);
        
        // Vérifier le jeton CSRF
        $submittedToken = $request->headers->get('X-CSRF-TOKEN') ?: ($data['_token'] ?? '');
        if ($this->csrfTokenManager && !$this->csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('checkout', $submittedToken))) {
            return $this->json(['error' => 'Jeton CSRF invalide'], 403);
        }
        
        // Vérifier que l'utilisateur est connecté
        if (!$this->security->getUser()) {
            return $this->json(['error' => 'Vous devez être connecté pour effectuer un paiement'], 401);
        }
        
        // Récupérer le panier depuis la session
        $cart = $this->session->get('cart', []);
        
        // Vérifier que le panier n'est pas vide
        if (empty($cart)) {
            return $this->json(['error' => 'Votre panier est vide'], 400);
        }
        
        // Vérifier les données de carte
        $cardNumber = $data['card_number'] ?? null;
        $cardExpiry = $data['card_expiry'] ?? null;
        $cardCvc = $data['card_cvc'] ?? null;
        
        // Nettoyer le numéro de carte (supprimer les espaces)
        $cardNumber = str_replace(' ', '', $cardNumber);
        
        // Valider les cartes de test
        $validTestCards = ['4242424242424242', '5555555555554444', '4000000000000002'];
        if (!in_array($cardNumber, $validTestCards)) {
            return $this->json(['error' => 'Numéro de carte invalide. Utilisez une carte de test.'], 400);
        }
        
        // Initialiser Stripe avec la clé secrète
        StripeSDK::setApiKey($_ENV['STRIPE_SECRET_KEY']);
        
        // Préparer les articles pour Stripe
        $lineItems = [];
        $total = 0;
        
        foreach ($cart as $id => $item) {
            $product = $this->entityManager->getRepository(Product::class)->find($id);
            if (!$product) {
                continue;
            }
            
            $lineItems[] = [
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => [
                        'name' => $item['name'],
                    ],
                    'unit_amount' => (int)($item['price'] * 100), // Stripe utilise les centimes
                ],
                'quantity' => $item['quantity'],
            ];
            
            $total += $item['price'] * $item['quantity'];
        }
        
        try {
            // Pour les cartes de test, nous créons directement la commande sans passer par Stripe
            if ($cardNumber === '4242424242424242' || $cardNumber === '5555555555554444') {
                $session = new \stdClass();
                $session->id = 'test_' . uniqid();
            } else {
                // Créer la session de paiement Stripe pour les autres cartes
                $session = StripeSession::create([
                    'payment_method_types' => ['card'],
                    'line_items' => $lineItems,
                    'mode' => 'payment',
                    'success_url' => $this->generateUrl('app_checkout_success', [], UrlGeneratorInterface::ABSOLUTE_URL),
                    'cancel_url' => $this->generateUrl('app_checkout_cancel', [], UrlGeneratorInterface::ABSOLUTE_URL),
                ]);
            }
            
            // Stocker les informations de la commande en session
            $orderData = [
                'stripe_session_id' => $session->id,
                'total' => $total,
                'items' => array_map(function($item) {
                    return [
                        'product_id' => $item['id'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'name' => $item['name']
                    ];
                }, array_values($cart))
            ];
            
            $this->session->set('pending_order', $orderData);
            
            // Créer la commande et les articles de commande
            $order = new Order();
            $order->setUser($this->getUser());
            $order->setStatus('pending');
            $order->setStripeSessionId($session->id);
            
            foreach ($cart as $id => $item) {
                $product = $this->productRepository->find($id);
                if ($product) {
                    $orderItem = new OrderItem();
                    $orderItem->setProduct($product);
                    $orderItem->setQuantity($item['quantity']);
                    $orderItem->setPrice($item['price']);
                    $order->addItem($orderItem);
                }
            }
            
            $order->calculateTotal();
            $this->entityManager->persist($order);
            $this->entityManager->flush();
            
            // Stocker l'ID de la commande dans la session pour la récupérer après le paiement
            $this->session->set('pending_order_id', $order->getId());
            
            // Si c'est une carte de test valide, mettre à jour le statut de la commande immédiatement
            if ($cardNumber === '4242424242424242' || $cardNumber === '5555555555554444') {
                $order->setStatus('paid');
                $order->setUpdatedAt(new \DateTimeImmutable());
                $this->entityManager->flush();
                
                // Envoyer les emails de confirmation
                if ($this->emailService) {
                    try {
                        $this->emailService->sendOrderConfirmation($order);
                        $this->emailService->sendNewOrderNotification($order);
                    } catch (\Exception $e) {
                        // Log l'erreur mais continuer le processus
                    }
                }
            }
            
            return $this->json(['id' => $session->id]);
            
        } catch (\Exception $e) {
            return $this->json(['error' => 'Une erreur est survenue lors de la création de la session de paiement: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @Route("/checkout/success", name="app_checkout_success")
     */
    public function success(Request $request): Response
    {
        $sessionId = $request->query->get('session_id');
        
        if (!$sessionId) {
            $this->addFlash('error', 'Session de paiement introuvable');
            return $this->redirectToRoute('cart_view');
        }
        
        try {
            // Vérifier la session Stripe
            StripeSDK::setApiKey($_ENV['STRIPE_SECRET_KEY']);
            $stripeSession = StripeSession::retrieve($sessionId);
            
            // Récupérer les données de la commande en attente
            $pendingOrder = $this->session->get('pending_order');
            
            if (!$pendingOrder || $pendingOrder['stripe_session_id'] !== $sessionId) {
                throw new \Exception('Commande introuvable ou session expirée');
            }
            
            // Vérifier si le paiement a réussi
            if ($stripeSession->payment_status !== 'paid') {
                throw new \Exception('Le paiement n\'a pas été effectué avec succès');
            }
            
            // Créer une nouvelle commande
            $order = new Order();
            
            // Associer l'utilisateur à la commande s'il est connecté
            /** @var User $user */
            $user = $this->getUser();
            if ($user) {
                $order->setUser($user);
            } else {
                // Si l'utilisateur n'est pas connecté, rediriger vers la connexion
                $this->addFlash('warning', 'Vous devez être connecté pour finaliser votre commande');
                return $this->redirectToRoute('app_login');
            }
            
            // Définir les informations de la commande
            $order->setStatus('paid');
            $order->setTotal($pendingOrder['total']);
            $order->setStripeSessionId($sessionId);
            $order->setCreatedAt(new \DateTimeImmutable());
            
            // Ajouter les articles à la commande
            foreach ($pendingOrder['items'] as $item) {
                $product = $this->entityManager->getRepository(Product::class)->find($item['product_id']);
                
                if (!$product) {
                    continue; // Ignorer les produits qui n'existent plus
                }
                
                $orderItem = new OrderItem();
                $orderItem->setProduct($product);
                $orderItem->setQuantity($item['quantity']);
                $orderItem->setPrice($item['price']);
                $orderItem->setOrderRef($order);
                
                $this->entityManager->persist($orderItem);
                $order->addItem($orderItem);
            }
            
            // Enregistrer la commande dans la base de données
            $this->entityManager->persist($order);
            $this->entityManager->flush();
            
            // Envoyer les emails de confirmation
            if ($this->emailService) {
                try {
                    $this->emailService->sendOrderConfirmation($order);
                    $this->emailService->sendNewOrderNotification($order);
                } catch (\Exception $e) {
                    // Log the error with more details
                    $this->addFlash('error', 'Une erreur est survenue lors de l\'envoi de l\'email: ' . $e->getMessage());
                    error_log('Email sending error: ' . $e->getMessage());
                    error_log('Email sending error details: ' . $e->getTraceAsString());
                }
            }
            
            // Nettoyer la session
            $this->session->remove('cart');
            $this->session->remove('pending_order');
            
            // Ajouter un message flash
            $this->addFlash('success', 'Votre commande a été enregistrée avec succès !');
            
            return $this->render('checkout/success.html.twig', [
                'order' => $order,
            ]);
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'Une erreur est survenue lors du traitement de votre commande: ' . $e->getMessage());
            return $this->redirectToRoute('cart_view');
        }
    }

    /**
     * @Route("/checkout/cancel", name="app_checkout_cancel")
     */
    public function cancel(): Response
    {
        // Nettoyer la session si nécessaire
        $this->session->remove('pending_order');
        $this->addFlash('warning', 'Votre paiement a été annulé. Vous pouvez réessayer quand vous le souhaitez.');
        return $this->redirectToRoute('cart_view');
    }
}
