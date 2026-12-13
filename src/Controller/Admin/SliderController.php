<?php

namespace App\Controller\Admin;

use App\Entity\Slider;
use App\Form\SliderType;
use App\Repository\SliderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/sliders')]
final class SliderController extends AbstractController
{
    #[Route('/nouveau', name: 'app_admin_slider_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $slider = new Slider();
        $form = $this->createForm(SliderType::class, $slider);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($slider);
            $entityManager->flush();
            $this->addFlash('success', 'Slide ajouté.');

            return $this->redirectToRoute('app_admin_slider_index');
        }

        return $this->render('admin/slider/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/modifier', name: 'app_admin_slider_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Slider $slider, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SliderType::class, $slider);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Slide modifié.');

            return $this->redirectToRoute('app_admin_slider_index');
        }

        return $this->render('admin/slider/edit.html.twig', ['slider' => $slider, 'form' => $form]);
    }

    #[Route('/{id}/supprimer', name: 'app_admin_slider_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Slider $slider, Request $request, EntityManagerInterface $entityManager): Response
    {
        $token = $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('delete_slider'.$slider->getId(), $token)) {
            $this->addFlash('danger', 'La suppression a été refusée. Recharge la page et réessaie.');

            return $this->redirectToRoute('app_admin_slider_index');
        }

        $entityManager->remove($slider);
        $entityManager->flush();
        $this->addFlash('success', 'Slide supprimé.');

        return $this->redirectToRoute('app_admin_slider_index');
    }

    #[Route('', name: 'app_admin_slider_index', methods: ['GET'])]
    public function index(SliderRepository $repository): Response
    {
        return $this->render('admin/slider/index.html.twig', [
            'sliders' => $repository->findBy([], ['id' => 'ASC']),
        ]);
    }
}
