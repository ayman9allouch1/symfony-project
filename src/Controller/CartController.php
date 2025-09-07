<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;

class CartController extends AbstractController
{
    #[Route('/cart', name: 'cart_view')]
    public function index(Request $request): Response
    {
        // Récupérer le panier de la session
        $session = $request->getSession();
        $cart = $session->get('cart', []);
        
        // Calculer le total
        $total = 0;
        foreach ($cart as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        return $this->render('cart/index.html.twig', [
            'cart' => $cart,
            'total' => $total,
            'itemCount' => count($cart)
        ]);
    }
}
