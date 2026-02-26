<?php

namespace App\Controller;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Webhook;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class StripeWebhookController extends AbstractController
{
    #[Route('/stripe/webhook', name: 'stripe_webhook', methods: ['POST'])]
    public function webhook(
        Request $request,
        EntityManagerInterface $entityManager,
        ParameterBagInterface $params
    ): Response {
        $payload = $request->getContent();
        $sigHeader = $request->headers->get('stripe-signature');
        $secret = $params->get('stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent(
                $payload,
                $sigHeader,
                $secret
            );
        } catch (\UnexpectedValueException $e) {
            return new Response('Invalid payload', 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            return new Response('Invalid signature', 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;

            // Vérification paiement OK
            if ($session->payment_status !== 'paid') {
                return new Response('Payment not completed', 200);
            }

            $orderId = $session->metadata->order_id ?? null;

            if (!$orderId) {
                return new Response('No order id', 200);
            }

            $order = $entityManager->getRepository(Order::class)->find($orderId);

            if (!$order) {
                return new Response('Order not found', 200);
            }

           
            if ($order->getStatus() === 'paid') {
                return new Response('Already processed', 200);
            }

            // decrement stock for each ordered item
            foreach ($order->getOrderDetails() as $detail) {
                $product = $detail->getProduct();
                if ($product) {
                    // helper on Product handles string/integer conversion and bounds
                    $product->decreaseStock($detail->getSize(), $detail->getQuantity());
                }
            }

            $order->setStatus('paid');
            $entityManager->flush();
        }

        return new Response('ok', 200);
    }
}
