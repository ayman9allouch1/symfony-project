<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/orders')]
#[IsGranted('ROLE_ADMIN')]
class OrderController extends AbstractController
{
    #[Route('/', name: 'admin_orders_index', methods: ['GET'])]
    public function index(OrderRepository $orderRepository): Response
    {
        return $this->render('admin/order/index.html.twig', [
            'orders' => $orderRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'admin_orders_show', methods: ['GET'])]
    public function show(Order $order): Response
    {
        return $this->render('admin/order/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/{id}/update-status', name: 'admin_orders_update_status', methods: ['POST'])]
    public function updateStatus(Request $request, Order $order, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('update-status'.$order->getId(), $request->request->get('_token'))) {
            $status = $request->request->get('status');
            if ($status && in_array($status, ['pending', 'paid', 'shipped', 'delivered', 'cancelled'])) {
                $order->setStatus($status);
                $order->setUpdatedAt(new \DateTimeImmutable());
                $entityManager->flush();
                
                $this->addFlash('success', 'Statut de la commande mis à jour avec succès');
            }
        }
        
        return $this->redirectToRoute('admin_orders_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/delete', name: 'admin_orders_delete', methods: ['POST'])]
    public function delete(Request $request, Order $order, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$order->getId(), $request->request->get('_token'))) {
            // First, delete all order items
            foreach ($order->getItems() as $orderItem) {
                $entityManager->remove($orderItem);
            }
            
            // Then delete the order
            $entityManager->remove($order);
            $entityManager->flush();
            
            $this->addFlash('success', 'La commande a été supprimée avec succès');
        } else {
            $this->addFlash('error', 'Jeton CSRF invalide, impossible de supprimer la commande');
        }
        
        return $this->redirectToRoute('admin_orders_index');
    }
}
