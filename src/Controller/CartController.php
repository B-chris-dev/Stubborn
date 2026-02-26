<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\Product;
use App\Form\SelectSizeType;
use App\Repository\ProductRepository;
use App\Service\StripeCheckoutService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;


class CartController extends AbstractController
{
    #[Route('/cart', name: 'app_cart')]
    public function index(SessionInterface $session,
     ProductRepository $productRepository,
     #[\Symfony\Component\DependencyInjection\Attribute\Autowire('%stripe.public_key%')]
      string $stripe_public_key)
    {
        $cart = $session->get('cart', []);
        $data = [];
        $total = 0;

        foreach ($cart as $id => $sizes) {
            $product = $productRepository->find($id);
            if (!$product) continue;

            if (!is_array($sizes)) continue;

            foreach ($sizes as $sizeKey => $item) {
                $data[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'size' => $item['size'],
                ];
                $total += $product->getPrice() * $item['quantity'];
            }
        }

        return $this->render('cart/index.html.twig', compact('data', 'total', 'stripe_public_key'));
    }

    #[Route('/add/{id}', name: 'add_cart', methods: ['POST'])]
    public function addArticleToCart(Product $product, Request $request, SessionInterface $session)
    {
        $form = $this->createForm(SelectSizeType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $size = $form->get('size')->getData();
            $cart = $session->get('cart', []);
            $id = $product->getId();

            if (!isset($cart[$id]) || !is_array($cart[$id])) {
                $cart[$id] = [];
            }

            if (isset($cart[$id][$size])) {
                $cart[$id][$size]['quantity']++;
            } else {
                $cart[$id][$size] = [
                    'quantity' => 1,
                    'size' => $size,
                ];
            }

            $session->set('cart', $cart);
            $this->addFlash('success', 'Produit ajouté au panier !');
        } else {
            $this->addFlash('error', 'Vous devez choisir une taille.');
        }

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/cart/remove/{id}/{size}', name: 'remove_cart')]
    public function removeArticleFromCart($id, $size, SessionInterface $session)
    {
        $cart = $session->get('cart', []);

        if (isset($cart[$id][$size])) {
            unset($cart[$id][$size]);
            if (empty($cart[$id])) {
                unset($cart[$id]);
            }
            $session->set('cart', $cart);
            $this->addFlash('success', 'Produit supprimé du panier !');
        } else {
            $this->addFlash('error', 'Produit non trouvé dans le panier.');
        }

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/cart/increase/{id}/{size}', name: 'increase_cart')]
    public function increaseQuantity($id, $size, SessionInterface $session)
    {
        $cart = $session->get('cart', []);

        if (isset($cart[$id][$size])) {
            $cart[$id][$size]['quantity']++;
            $session->set('cart', $cart);
            $this->addFlash('success', 'Quantité augmentée !');
        } else {
            $this->addFlash('error', 'Produit non trouvé dans le panier.');
        }

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/cart/decrease/{id}/{size}', name: 'decrease_cart')]
    public function decreaseQuantity($id, $size, SessionInterface $session)
    {
        $cart = $session->get('cart', []);

        if (isset($cart[$id][$size])) {
            $cart[$id][$size]['quantity']--;
            if ($cart[$id][$size]['quantity'] < 1) {
                unset($cart[$id][$size]);
            }
            if (empty($cart[$id])) {
                unset($cart[$id]);
            }
            $session->set('cart', $cart);
            $this->addFlash('success', 'Quantité mise à jour !');
        } else {
            $this->addFlash('error', 'Produit non trouvé dans le panier.');
        }

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/cart/checkout', name: 'app_cart_checkout', methods: ['POST'])]
public function checkout(
    SessionInterface $session,
    ProductRepository $productRepository,
    StripeCheckoutService $stripe,
    EntityManagerInterface $entityManager,
    #[\Symfony\Component\DependencyInjection\Attribute\Autowire('%stripe.public_key%')]
    string $stripe_public_key
): Response {
    $cart = $session->get('cart', []);

    if (empty($cart)) {
        $this->addFlash('error', 'Votre panier est vide.');
        return $this->redirectToRoute('app_cart');
    }

    $successUrl = $this->generateUrl(
        'app_payment_success',
        [],
        UrlGeneratorInterface::ABSOLUTE_URL
    );

    $cancelUrl = $this->generateUrl(
        'app_payment_cancel',
        [],
        UrlGeneratorInterface::ABSOLUTE_URL
    );

    $lineItems = [];
    $total = 0; 
        // keep a list of order detail data so we can persist after creating the order
        $detailsData = [];

        foreach ($cart as $productId => $sizes) {
            $product = $productRepository->find($productId);
            if (!$product) continue;

            foreach ($sizes as $size => $item) {
                $lineItems[] = [
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => (int) round($product->getPrice() * 100),
                        'product_data' => [
                            'name' => $product->getName(),
                            'description' => 'Taille : ' . $size,
                        ],
                    ],
                    'quantity' => $item['quantity'],
                ];

                $total += $product->getPrice() * $item['quantity'];

                $detailsData[] = [
                    'product' => $product,
                    'size' => $size,
                    'quantity' => $item['quantity'],
                    'subTotal' => $product->getPrice() * $item['quantity'],
                ];
            }
        }

        if (empty($lineItems)) {
            $this->addFlash('error', 'Impossible de passer la commande.');
            return $this->redirectToRoute('app_cart');
        }

        // UNE SEULE COMMANDE
        $order = new Order();
        $order->setAmount(number_format($total, 2, '.', ''));
        $order->setStatus('pending');

        $entityManager->persist($order);
        $entityManager->flush(); // ID DISPONIBLE

        // persist order details linked to this order
        foreach ($detailsData as $d) {
            $orderDetail = new \App\Entity\OrderDetails();
            $orderDetail->setProduct($d['product']);
            $orderDetail->setRelatedOrder($order);
            $orderDetail->setQuantity($d['quantity']);
            $orderDetail->setSubTotal(number_format($d['subTotal'], 2, '.', ''));
            $orderDetail->setSize($d['size']);
            $entityManager->persist($orderDetail);
        }
        $entityManager->flush();

        try {
            // create a Stripe session using the service method defined earlier
            $sessionStripe = $stripe->createSession(
                $lineItems,
                $successUrl,
                $cancelUrl,
                $order->getId()
            );

            // clear cart only after session creation succeeded
            $session->set('cart', []);

            return $this->json(['sessionId' => $sessionStripe->id]);
        } catch (\Exception $e) {
            $this->addFlash('error', 'Paiement annulé ou échoué.');
            return $this->redirectToRoute('app_cart');
        }
    }
}
