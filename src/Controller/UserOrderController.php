<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;

/**
 * @IsGranted("ROLE_USER")
 */
class UserOrderController extends AbstractController
{
    /**
     * @Route("/account/orders", name="user_orders")
     */
    public function index(OrderRepository $orderRepository): Response
    {
        $user = $this->getUser();
        $orders = $orderRepository->findBy(['user' => $user], ['createdAt' => 'DESC']);

        return $this->render('user_order/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    /**
     * @Route("/account/orders/{id}", name="user_order_show", requirements={"id"="\d+"})
     */
    public function show(Order $order): Response
    {
        // Security check: make sure the user can only see their own orders
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot access this order');
        }

        return $this->render('user_order/show.html.twig', [
            'order' => $order,
        ]);
    }
}
