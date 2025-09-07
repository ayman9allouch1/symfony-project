<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;

/**
 * @Route("/account")
 */
class AccountOrdersController extends AbstractController
{
    private $security;
    private $orderRepository;

    public function __construct(Security $security, OrderRepository $orderRepository)
    {
        $this->security = $security;
        $this->orderRepository = $orderRepository;
    }

    /**
     * @Route("/orders", name="app_account_orders")
     */
    public function index(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        
        $user = $this->getUser();
        $orders = $this->orderRepository->findBy(['user' => $user], ['createdAt' => 'DESC']);
        
        return $this->render('account/orders.html.twig', [
            'orders' => $orders,
        ]);
    }

    /**
     * @Route("/orders/{id}", name="app_account_order_show", requirements={"id"="\d+"})
     */
    public function show(Order $order): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        
        // Vérifier que l'utilisateur est bien le propriétaire de la commande
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas autorisé à accéder à cette commande.');
        }
        
        return $this->render('account/order_show.html.twig', [
            'order' => $order,
        ]);
    }
    
    /**
     * @Route("/orders/{id}/invoice", name="app_account_order_invoice", requirements={"id"="\d+"})
     */
    public function invoice(Order $order): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        
        // Vérifier que l'utilisateur est bien le propriétaire de la commande
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas autorisé à accéder à cette facture.');
        }
        
        // Générer la facture (à implémenter plus tard)
        
        return $this->render('account/order_invoice.html.twig', [
            'order' => $order,
        ]);
    }
}
