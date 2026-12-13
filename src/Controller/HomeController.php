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

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(CategoryRepository $categoryRepository, SliderRepository $sliderRepository): Response
    {
        $produits = [
            [
                'nom' => 'Stage 1',
                'prix' => 349,
                'description' => 'Optimisation ECU • Sans modification mécanique',
                'image' => 'images/categories/stages.webp',
            ],
            [
                'nom' => 'Downpipe inox',
                'prix' => 299,
                'description' => 'Échappement inox • Pour votre préparation moteur',
                'image' => 'images/categories/downpipes.webp',
            ],
            [
                'nom' => 'Filtre à air sport',
                'prix' => 79,
                'description' => 'Filtration sport • Pour votre admission',
                'image' => 'images/categories/filtres-a-air.webp',
            ],
            [
                'nom' => 'Carto Pop & Bang',
                'prix' => 179,
                'description' => 'Cartographie moteur • Sonorité à la décélération',
                'image' => 'images/produits/pop-and-bang-version-originale.webp',
            ],
        ];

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
    ): Response {
        $categorieId = $request->query->getInt('categorie', 0);
        $marqueId = $request->query->getInt('marque', 0);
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
