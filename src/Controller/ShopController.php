<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\ProductRepository;
use App\Form\PriceFilterType;
use Symfony\Component\HttpFoundation\Request;

final class ShopController extends AbstractController
{
    #[Route('/products', name: 'app_shop')]
    public function index(ProductRepository $productRepository, Request $request): Response
    {
        // Création du formulaire GET sans CSRF
        $form = $this->createForm(PriceFilterType::class, null, [
            'method' => 'GET',
            'csrf_protection' => false,
        ]);

        $form->handleRequest($request);

        $min = null;
        $max = null;

        // Récupération de la valeur sélectionnée
        $range = $request->query->get('range') ?? null;
        if ($range) {
            [$min, $max] = explode('-', $range);
            $min = (float) $min;
            $max = (float) $max;
        }

        $products = $productRepository->filterByPrice($min, $max);

        return $this->render('shop/index.html.twig', [
            'products' => $products,
            'form' => $form->createView(),
        ]);
    }
}
