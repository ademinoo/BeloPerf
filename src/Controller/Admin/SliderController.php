<?php

namespace App\Controller\Admin;

use App\Repository\SliderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/sliders')]
final class SliderController extends AbstractController
{
    #[Route('', name: 'app_admin_slider_index', methods: ['GET'])]
    public function index(SliderRepository $repository): Response
    {
        return $this->render('admin/slider/index.html.twig', [
            'sliders' => $repository->findBy([], ['id' => 'ASC']),
        ]);
    }
}
