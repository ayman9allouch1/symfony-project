<?php

namespace App\Service;

use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;

/**
 * Stripe service for handling payment operations
 */
class StripeService
{
    private $stripeSecretKey;
    private $stripePublicKey;

    public function setStripeSecretKey(string $stripeSecretKey): void
    {
        $this->stripeSecretKey = $stripeSecretKey;
    }

    public function setStripePublicKey(string $stripePublicKey): void
    {
        $this->stripePublicKey = $stripePublicKey;
    }

    public function getStripePublicKey(): ?string
    {
        return $this->stripePublicKey;
    }

    public function getStripeSecretKey(): ?string
    {
        return $this->stripeSecretKey;
    }

    public function createCheckoutSession(array $items): array
    {
        Stripe::setApiKey($this->stripeSecretKey);

        try {
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => $items,
                'mode' => 'payment',
                'success_url' => 'http://localhost:8000/checkout/success',
                'cancel_url' => 'http://localhost:8000/checkout/cancel',
            ]);

            return [
                'success' => true,
                'session_id' => $session->id,
                'public_key' => $this->stripePublicKey
            ];
        } catch (ApiErrorException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
