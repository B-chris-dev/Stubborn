<?php

namespace App\Service;

use Stripe\StripeClient;
use Stripe\Checkout\Session;

class StripeCheckoutService
{
    private StripeClient $stripe;

    public function __construct(StripeClient $stripe)
    {
        $this->stripe = $stripe;
    }

    public function createSession(
        array $lineItems,
        string $successUrl,
        string $cancelUrl,
        int $orderId
    ): Session {
        return $this->stripe->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => $lineItems,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'metadata' => [
                'order_id' => $orderId,
            ],
        ]);
    }
}
