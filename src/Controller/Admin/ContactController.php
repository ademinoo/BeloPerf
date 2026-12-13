<?php

namespace App\Controller\Admin;

use App\Repository\ContactRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/contacts')]
final class ContactController extends AbstractController
{
    #[Route('', name: 'app_admin_contact_index', methods: ['GET'])]
    public function index(ContactRepository $repository): Response
    {
        return $this->render('admin/contact/index.html.twig', [
            'contacts' => $repository->findBy([], ['id' => 'ASC']),
        ]);
    }
}
