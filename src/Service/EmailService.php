<?php

namespace App\Service;

use App\Entity\Order;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

class EmailService
{
    private $mailer;
    private $adminEmail;
    private $senderEmail;
    private $senderName;

    public function __construct(
        MailerInterface $mailer,
        string $adminEmail = 'admin@votre-boutique.com',
        string $senderEmail = 'no-reply@votre-boutique.com',
        string $senderName = 'Votre Boutique'
    ) {
        $this->mailer = $mailer;
        $this->adminEmail = $adminEmail;
        $this->senderEmail = $senderEmail;
        $this->senderName = $senderName;
    }

    /**
     * Envoie un email de confirmation de commande au client
     */
    public function sendOrderConfirmation(Order $order): void
    {
        try {
            error_log('Attempting to send order confirmation email to: ' . $order->getUser()->getEmail());
            
            $email = (new TemplatedEmail())
                ->from(new Address($this->senderEmail, $this->senderName))
                ->to(new Address($order->getUser()->getEmail()))
                ->subject('Confirmation de votre commande #' . $order->getId())
                ->htmlTemplate('emails/order_confirmation.html.twig')
                ->context([
                    'order' => $order,
                ]);

            $this->mailer->send($email);
            error_log('Successfully sent order confirmation email to: ' . $order->getUser()->getEmail());
        } catch (\Exception $e) {
            error_log('Error sending order confirmation email: ' . $e->getMessage());
            error_log('Error details: ' . $e->getTraceAsString());
            throw $e; // Re-throw the exception to be caught by the controller
        }
    }

    /**
     * Envoie une notification de nouvelle commande à l'administrateur
     */
    public function sendNewOrderNotification(Order $order): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->senderEmail, $this->senderName))
            ->to(new Address($this->adminEmail))
            ->subject('Nouvelle commande #' . $order->getId())
            ->htmlTemplate('emails/admin_new_order.html.twig')
            ->context([
                'order' => $order,
            ]);

        $this->mailer->send($email);
    }

    /**
     * Envoie un email de mise à jour de statut de commande au client
     */
    public function sendOrderStatusUpdate(Order $order, string $previousStatus): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->senderEmail, $this->senderName))
            ->to(new Address($order->getUser()->getEmail()))
            ->subject('Mise à jour de votre commande #' . $order->getId())
            ->htmlTemplate('emails/order_status_update.html.twig')
            ->context([
                'order' => $order,
                'previousStatus' => $previousStatus,
            ]);

        $this->mailer->send($email);
    }
}
