<?php

namespace App\Controller\Admin;

use App\Repository\BrandRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/marques')]
final class BrandController extends AbstractController
{
    #[Route('', name: 'app_admin_brand_index', methods: ['GET'])]
    public function index(BrandRepository $repository): Response
    {
        return $this->render('admin/brand/index.html.twig', [
            'brands' => $repository->findBy([], ['id' => 'ASC']),
        ]);
    }
}
