<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Form\ContactType;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\BrandRepository;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\SliderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Pagination\PaginatorInterface;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository,
        SliderRepository $sliderRepository,
    ): Response
    {
        $produits = $productRepository->findBy(['bestSeller' => true]);

        $avis = [
            ['auteur' => 'Enzo B.', 'message' => 'De bons conseils pour choisir les pièces adaptées à ma voiture.'],
            ['auteur' => 'Adem D.', 'message' => 'Les différences entre les stages sont faciles à comprendre.'],
            ['auteur' => 'Axel R.', 'message' => 'J’ai trouvé rapidement les pièces d’admission que je cherchais.'],
        ];

        return $this->render('index.html.twig', [
            'produits' => $produits,
            'avis' => $avis,
            'categories' => $categoryRepository->findBy([], ['id' => 'ASC'], 5), // affiche que 5 categ
            'slides' => $sliderRepository->findBy([], ['id' => 'ASC']),
        ]);
    }

    #[Route('/boutique', name: 'app_shop')]
    public function boutique(
        Request $request,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        BrandRepository $brandRepository,
        PaginatorInterface $paginator,
    ): Response {
        $categorieId = $request->query->getInt('categorie', 0);
        $marqueId = $request->query->getInt('marque', 0);

        $page = max(1, $request->query->getInt('page', 1));

        $criteres = [];

        if ($categorieId !== 0) {
            $criteres['category'] = $categorieId;
        }

        if ($marqueId !== 0) {
            $criteres['brand'] = $marqueId;
        }

        $produits = $productRepository->findBy($criteres, ['id' => 'ASC']);
        $prixMax = $request->query->getString('prixMax');

        if (is_numeric($prixMax) && (float) $prixMax >= 0) {
            $prixMaxCentimes = round((float) $prixMax * 100);

            $produits = array_filter(
                $produits,
                static fn ($produit): bool => $produit->getPrice() <= $prixMaxCentimes,
            );
        }

        $produits = $paginator->query($produits)
            ->perPage(10)
            ->throwOnOutOfRange()
            ->paginate(page: $page);

        return $this->render('shop.html.twig', [
            'prixMax' => $prixMax,
            'produits' => $produits,
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
            'categorieId' => $categorieId,
            'marques' => $brandRepository->findBy([], ['name' => 'ASC']),
            'marqueId' => $marqueId,
        ]);
    }

    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function contact(Request $request, EntityManagerInterface $entityManager): Response
    {
        $contact = new Contact();
        $sujet = $request->query->getString('sujet');
        if ($sujet !== '') {
            $contact->setMessage('Demande concernant '.$sujet.'.');
        }

        $form = $this->createForm(ContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($contact);
            $entityManager->flush();
            $this->addFlash('success', 'Ta demande a été enregistrée. Nous te recontacterons.');

            return $this->redirectToRoute('app_contact');
        }

        return $this->render('contact.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/a-propos', name: 'app_about', methods: ['GET'])]
    public function about(): Response
    {
        return $this->render('about.html.twig');
    }
}
