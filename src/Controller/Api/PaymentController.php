<?php

namespace App\Controller\Api;

use App\Service\StripeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\Product;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PaymentController extends AbstractController
{
    private $stripeService;

    public function __construct(StripeService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    #[Route('/payment/init', name: 'api_payment_init', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function initPayment(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        // Get the product from the database
        $product = $this->getDoctrine()
            ->getRepository(Product::class)
            ->find($data['items'][0]['id']);

        if (!$product) {
            return $this->json(['error' => 'Product not found'], 404);
        }

        // Check if product is in stock
        if ($product->getStock() < $data['items'][0]['quantity']) {
            return $this->json([
                'error' => 'Not enough stock available',
                'available' => $product->getStock()
            ], 400);
        }

        $items = [
            [
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => [
                        'name' => $product->getName(),
                        'description' => $product->getDescription(),
                    ],
                    'unit_amount' => $product->getPrice() * 100, // Convert to cents
                ],
                'quantity' => $data['items'][0]['quantity'],
            ]
        ];

        $response = $this->stripeService->createCheckoutSession($items);
        return $this->json($response);
    }

    #[Route('/api/payment/success', name: 'api_payment_success')]
    public function success(): JsonResponse
    {
        return $this->json([
            'success' => true,
            'message' => 'Payment successful'
        ]);
    }

    #[Route('/api/payment/cancel', name: 'api_payment_cancel')]
    public function cancel(): JsonResponse
    {
        return $this->json([
            'success' => false,
            'message' => 'Payment cancelled'
        ]);
    }
}
