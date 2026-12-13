<?php

namespace App\Controller\Admin;

use App\Entity\Brand;
use App\Form\BrandType;
use App\Repository\BrandRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/marques')]
final class BrandController extends AbstractController
{
    #[Route('/nouvelle', name: 'app_admin_brand_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $brand = new Brand();
        $form = $this->createForm(BrandType::class, $brand);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($brand);
            $entityManager->flush();

            $this->addFlash('success', 'Marque ajoutée.');

            return $this->redirectToRoute('app_admin_brand_index');
        }

        return $this->render('admin/brand/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_admin_brand_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Brand $brand, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(BrandType::class, $brand);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Marque modifiée.');

            return $this->redirectToRoute('app_admin_brand_index');
        }

        return $this->render('admin/brand/edit.html.twig', [
            'brand' => $brand,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_admin_brand_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Brand $brand, Request $request, EntityManagerInterface $entityManager): Response
    {
        $token = $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('delete_brand'.$brand->getId(), $token)) {
            $this->addFlash('danger', 'La suppression a été refusée. Recharge la page et réessaie.');

            return $this->redirectToRoute('app_admin_brand_index');
        }

        if (!$brand->getProducts()->isEmpty()) {
            $this->addFlash('warning', 'Impossible de supprimer cette marque : des produits y sont associés.');

            return $this->redirectToRoute('app_admin_brand_index');
        }

        $entityManager->remove($brand);
        $entityManager->flush();

        $this->addFlash('success', 'Marque supprimée.');

        return $this->redirectToRoute('app_admin_brand_index');
    }

    #[Route('', name: 'app_admin_brand_index', methods: ['GET'])]
    public function index(BrandRepository $repository): Response
    {
        return $this->render('admin/brand/index.html.twig', [
            'brands' => $repository->findBy([], ['id' => 'ASC']),
        ]);
    }
}
