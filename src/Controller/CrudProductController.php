<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Form\SelectSizeType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/crud/product')]
final class CrudProductController extends AbstractController

{
    

    #[Route('/admin', name: 'app_crud_product_index', methods: ['GET', 'POST'])]
    
    public function new(Request $request, EntityManagerInterface $entityManager, ProductRepository $productRepository): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($product);
            $entityManager->flush();

            return $this->redirectToRoute('app_crud_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('crud_product/index.html.twig', [
            'product' => $product,
            'products' => $productRepository->findAll(),
            'productForm' => $form,
        ]);
    }


    #[Route('/{id}', name: 'app_crud_product_show', methods: ['GET'])]
    public function show(Product $product): Response
    {
        $form = $this->createForm(SelectSizeType::class);
        return $this->render('crud_product/details.html.twig', [
            'product' => $product,
            'form' => $form->createView(),
            
        ]);
    }


    #[Route('/{id}/edit', name: 'app_crud_product_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_crud_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('crud_product/edit.html.twig', [
            'product' => $product,
            'productForm' => $form,
        ]);
    }


    #[Route('/{id}', name: 'app_crud_product_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($product);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_crud_product_index', [], Response::HTTP_SEE_OTHER);
    }
}
