<?php

namespace App\Controller;

use Stripe\Stripe;
use Stripe\Checkout\Session;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class StripeController extends AbstractController
{
    #[Route('/paiement', name: 'stripe_paiement')]
    public function paiement(): Response
    {
        return $this->render('stripe/paiement.html.twig', [
            'stripe_public_key' => $_ENV['STRIPE_PUBLIC_KEY'], 
        ]);
    }

    #[Route('/create-checkout-session', name: 'stripe_checkout', methods: ['POST'])]
    public function createCheckoutSession(): JsonResponse
    {
        Stripe::setApiKey($_ENV['STRIPE_SECRET_KEY']);
        
        $session = Session::create([ 
            'payment_method_types' => ['card'], 
            'line_items' => [[ 
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => ['name' => 'Produit Test'], 
                    'unit_amount' => 1500, // 15,00 €
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => $this->generateUrl('app_success', [], 0),
            'cancel_url' => $this->generateUrl('app_cancel', [], 0),
        ]);
        
        return $this->json(['id' => $session->id]);
    }

    #[Route('/success', name: 'app_success')]
    public function success(): Response
    {
        return new Response('<h1>Paiement réussi !</h1>');
    }

    #[Route('/cancel', name: 'app_cancel')]
    public function cancel(): Response
    {
        return new Response('<h1>Paiement annulé.</h1>');
    }
}
