<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Stripe\Webhook;
use Stripe\Stripe;
use Psr\Log\LoggerInterface;

class WebhookController extends AbstractController
{
    /**
     * @Route("/webhook/stripe", name="webhook_stripe", methods={"POST"})
     */
    public function handleWebhook(
        Request $request,
        EntityManagerInterface $entityManager,
        OrderRepository $orderRepository,
        LoggerInterface $logger,
        EmailService $emailService,
        string $stripeWebhookSecret
    ): Response {
        $payload = $request->getContent();
        $sigHeader = $request->headers->get('Stripe-Signature');
        $event = null;

        try {
            // Vérifier la signature du webhook
            $event = \Stripe\Webhook::constructEvent(
                $payload, 
                $sigHeader, 
                $stripeWebhookSecret
            );
        } catch (\UnexpectedValueException $e) {
            // Données invalides
            $logger->error('Webhook error while parsing basic request: ' . $e->getMessage());
            return new Response('Invalid payload', 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            // Signature invalide
            $logger->error('Webhook error: Invalid signature: ' . $e->getMessage());
            return new Response('Invalid signature', 400);
        }

        // Gérer l'événement
        switch ($event->type) {
            case 'checkout.session.completed':
                $session = $event->data->object;
                $logger->info('Webhook: checkout.session.completed', ['session_id' => $session->id]);
                
                // Mettre à jour le statut de la commande
                $order = $orderRepository->findOneBy(['stripeSessionId' => $session->id]);
                if ($order) {
                    $previousStatus = $order->getStatus();
                    $order->setStatus('paid');
                    $order->setUpdatedAt(new \DateTimeImmutable());
                    $entityManager->persist($order);
                    $entityManager->flush();
                    
                    $logger->info('Order status updated to paid', ['order_id' => $order->getId()]);
                    
                    // Envoyer un email de confirmation au client
                    try {
                        $emailService->sendOrderConfirmation($order);
                        $emailService->sendNewOrderNotification($order);
                        $logger->info('Order confirmation emails sent', ['order_id' => $order->getId()]);
                    } catch (\Exception $e) {
                        $logger->error('Failed to send order confirmation emails', [
                            'order_id' => $order->getId(),
                            'error' => $e->getMessage()
                        ]);
                    }
                }
                break;
                
            case 'checkout.session.expired':
                $session = $event->data->object;
                $logger->info('Webhook: checkout.session.expired', ['session_id' => $session->id]);
                
                // Mettre à jour le statut de la commande
                $order = $orderRepository->findOneBy(['stripeSessionId' => $session->id]);
                if ($order) {
                    $order->setStatus('expired');
                    $order->setUpdatedAt(new \DateTimeImmutable());
                    $entityManager->persist($order);
                    $entityManager->flush();
                    
                    $logger->info('Order status updated to expired', ['order_id' => $order->getId()]);
                }
                break;
                
            // Ajouter d'autres événements Stripe si nécessaire
            
            default:
                $logger->info('Received unhandled event type', ['type' => $event->type]);
        }

        return new Response('Webhook received', 200);
    }
}
