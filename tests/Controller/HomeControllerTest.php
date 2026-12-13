<?php

namespace App\Tests\Controller;

use App\DataFixtures\AppFixtures;
use App\DataFixtures\CategoryFixtures;
use App\DataFixtures\ContactFixtures;
use App\DataFixtures\ProductFixtures;
use App\DataFixtures\SliderFixtures;
use App\Entity\Admin;
use App\Repository\BrandRepository;
use App\Repository\CategoryRepository;
use App\Repository\SliderRepository;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Loader;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomeControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->client->disableReboot();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $loader = new Loader();
        foreach ([AppFixtures::class, CategoryFixtures::class, ContactFixtures::class, ProductFixtures::class, SliderFixtures::class] as $fixture) {
            $loader->addFixture(new $fixture());
        }

        (new ORMExecutor($entityManager))->execute($loader->getFixtures(), true);

        $admin = (new Admin())
            ->setEmail('admin@example.test')
            ->setUsername('admin')
            ->setRoles(['ROLE_ADMIN'])
            ->setPassword('unused-in-loginUser-tests');
        $entityManager->persist($admin);
        $entityManager->flush();
        $this->client->loginUser($admin);
    }

    public function testCategoryFormCreatesCategoryAndShowsOneFlash(): void
    {
        $this->client->request('GET', '/admin/categories/nouvelle');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="category[_token]"]');
        $this->client->submitForm('Ajouter', ['category[name]' => 'Accessoires']);
        self::assertResponseRedirects('/admin/categories');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-success', 'Catégorie ajoutée.');
        self::assertSelectorCount(8, '.admin-table tbody tr');

        $category = static::getContainer()->get(CategoryRepository::class)->findOneBy(['name' => 'Accessoires']);
        self::assertNotNull($category);
        self::assertCount(0, $category->getProducts());

        $this->client->request('GET', '/admin/categories');
        self::assertSelectorCount(0, '.admin-flash');
    }

    public function testCategoryFormRejectsBlankAndDuplicateNames(): void
    {
        $this->client->request('GET', '/admin/categories/nouvelle');
        $this->client->submitForm('Ajouter', ['category[name]' => '']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.admin-form', 'Renseigne le nom');

        $this->client->request('GET', '/admin/categories/nouvelle');
        $this->client->submitForm('Ajouter', ['category[name]' => 'Stages']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.admin-form', 'Cette catégorie existe déjà.');
        self::assertCount(7, static::getContainer()->get(CategoryRepository::class)->findAll());
    }

    public function testCategoryFormRejectsInvalidCsrfToken(): void
    {
        $this->client->request('POST', '/admin/categories/nouvelle', [
            'category' => ['name' => 'Catégorie sans jeton', '_token' => 'incorrect'],
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertNull(static::getContainer()->get(CategoryRepository::class)->findOneBy(['name' => 'Catégorie sans jeton']));
    }

    public function testCategoryEditPrefillsAndUpdatesWithoutCreatingAnotherCategory(): void
    {
        $repository = static::getContainer()->get(CategoryRepository::class);
        $category = $repository->findOneBy(['name' => 'Stages']);
        $id = $category->getId();
        $url = '/admin/categories/'.$id.'/modifier';

        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="category[name]"][value="Stages"]');
        $this->client->submitForm('Enregistrer les modifications', ['category[name]' => 'Préparation moteur']);
        self::assertResponseRedirects('/admin/categories');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-success', 'Catégorie modifiée.');

        $repository = static::getContainer()->get(CategoryRepository::class);
        $updated = $repository->find($id);
        self::assertSame('Préparation moteur', $updated->getName());
        self::assertCount(3, $updated->getProducts());
        self::assertCount(7, $repository->findAll());

        $this->client->request('GET', $url);
        $this->client->submitForm('Enregistrer les modifications', ['category[name]' => 'Préparation moteur']);
        self::assertResponseRedirects('/admin/categories');
    }

    public function testCategoryEditRejectsInvalidNamesAndMissingCategory(): void
    {
        $repository = static::getContainer()->get(CategoryRepository::class);
        $id = $repository->findOneBy(['name' => 'Stages'])->getId();
        $url = '/admin/categories/'.$id.'/modifier';

        foreach (['' => 'Renseigne le nom', 'Admission' => 'Cette catégorie existe déjà.'] as $name => $error) {
            $this->client->request('GET', $url);
            $this->client->submitForm('Enregistrer les modifications', ['category[name]' => $name]);
            self::assertResponseStatusCodeSame(422);
            self::assertSelectorTextContains('.admin-form', $error);
        }

        $this->client->request('POST', $url, ['category' => ['name' => 'Sans jeton', '_token' => 'incorrect']]);
        self::assertResponseStatusCodeSame(422);

        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $manager->clear();
        self::assertSame('Stages', $manager->getRepository(\App\Entity\Category::class)->find($id)->getName());

        $this->client->request('GET', '/admin/categories/999999/modifier');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/admin/categories/inconnu/modifier');
        self::assertResponseStatusCodeSame(404);
    }

    public function testEmptyCategoryCanBeDeleted(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $category = new \App\Entity\Category();
        $category->setName('Catégorie vide');
        $manager->persist($category);
        $manager->flush();
        $id = $category->getId();

        $crawler = $this->client->request('GET', '/admin/categories');
        $form = $crawler->filter(sprintf('form[action="/admin/categories/%d/supprimer"]', $id))->form();
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/categories');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-success', 'Catégorie supprimée.');
        self::assertNull(static::getContainer()->get(CategoryRepository::class)->find($id));
        self::assertSelectorCount(7, '.admin-table tbody tr');
    }

    public function testCategoryWithProductsCannotBeDeleted(): void
    {
        $id = static::getContainer()->get(CategoryRepository::class)->findOneBy(['name' => 'Stages'])->getId();
        $crawler = $this->client->request('GET', '/admin/categories');
        $form = $crawler->filter(sprintf('form[action="/admin/categories/%d/supprimer"]', $id))->form();
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/categories');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-warning', 'des produits y sont associés');
        $category = static::getContainer()->get(CategoryRepository::class)->find($id);
        self::assertNotNull($category);
        self::assertCount(3, $category->getProducts());
    }

    public function testCategoryDeletionRequiresValidCsrfTokenAndPost(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $category = new \App\Entity\Category();
        $category->setName('À conserver');
        $manager->persist($category);
        $manager->flush();
        $id = $category->getId();
        $url = '/admin/categories/'.$id.'/supprimer';

        $this->client->request('POST', $url, ['_token' => 'incorrect']);
        self::assertResponseRedirects('/admin/categories');
        $this->client->followRedirect();
        self::assertSelectorExists('.admin-flash-danger');
        self::assertNotNull(static::getContainer()->get(CategoryRepository::class)->find($id));

        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(405);

        $this->client->request('POST', '/admin/categories/999999/supprimer', ['_token' => 'incorrect']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testBrandCanBeCreatedEditedAndDeletedWhenEmpty(): void
    {
        $this->client->request('GET', '/admin/marques/nouvelle');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="brand[_token]"]');
        $this->client->submitForm('Ajouter', ['brand[name]' => 'Nouvelle marque']);
        self::assertResponseRedirects('/admin/marques');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-success', 'Marque ajoutée.');
        $brand = static::getContainer()->get(BrandRepository::class)->findOneBy(['name' => 'Nouvelle marque']);
        self::assertNotNull($brand);
        $id = $brand->getId();

        $this->client->request('GET', '/admin/marques/'.$id.'/modifier');
        self::assertSelectorExists('input[name="brand[name]"][value="Nouvelle marque"]');
        $this->client->submitForm('Enregistrer les modifications', ['brand[name]' => 'Marque renommée']);
        self::assertResponseRedirects('/admin/marques');
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-success', 'Marque modifiée.');
        self::assertSame('Marque renommée', static::getContainer()->get(BrandRepository::class)->find($id)->getName());

        $form = $crawler->filter(sprintf('form[action="/admin/marques/%d/supprimer"]', $id))->form();
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/marques');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-success', 'Marque supprimée.');
        self::assertNull(static::getContainer()->get(BrandRepository::class)->find($id));
        self::assertSelectorCount(3, '.admin-table tbody tr');
    }

    public function testBrandFormRejectsBlankDuplicateAndTooLongNames(): void
    {
        foreach (['', 'BeloPerf', str_repeat('a', 101)] as $name) {
            $this->client->request('GET', '/admin/marques/nouvelle');
            $this->client->submitForm('Ajouter', ['brand[name]' => $name]);
            self::assertResponseStatusCodeSame(422);
        }
        self::assertCount(3, static::getContainer()->get(BrandRepository::class)->findAll());

        $id = static::getContainer()->get(BrandRepository::class)->findOneBy(['name' => 'BeloPerf'])->getId();
        foreach (['', 'BeloPerf Parts'] as $name) {
            $this->client->request('GET', '/admin/marques/'.$id.'/modifier');
            $this->client->submitForm('Enregistrer les modifications', ['brand[name]' => $name]);
            self::assertResponseStatusCodeSame(422);
        }

        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $manager->clear();
        self::assertSame('BeloPerf', $manager->getRepository(\App\Entity\Brand::class)->find($id)->getName());
    }

    public function testUsedBrandCanBeRenamedButNotDeleted(): void
    {
        $id = static::getContainer()->get(BrandRepository::class)->findOneBy(['name' => 'BeloPerf'])->getId();
        $this->client->request('GET', '/admin/marques/'.$id.'/modifier');
        $this->client->submitForm('Enregistrer les modifications', ['brand[name]' => 'BeloPerf Atelier']);
        self::assertResponseRedirects('/admin/marques');
        $crawler = $this->client->followRedirect();
        $form = $crawler->filter(sprintf('form[action="/admin/marques/%d/supprimer"]', $id))->form();
        $this->client->submit($form);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-warning', 'des produits y sont associés');
        $brand = static::getContainer()->get(BrandRepository::class)->find($id);
        self::assertNotNull($brand);
        self::assertSame('BeloPerf Atelier', $brand->getName());
        self::assertCount(4, $brand->getProducts());
    }

    public function testBrandActionsRejectInvalidTokensAndUnknownIds(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $brand = new \App\Entity\Brand();
        $brand->setName('Marque protégée');
        $manager->persist($brand);
        $manager->flush();
        $id = $brand->getId();

        $this->client->request('POST', '/admin/marques/nouvelle', ['brand' => ['name' => 'Sans jeton', '_token' => 'incorrect']]);
        self::assertResponseStatusCodeSame(422);

        $this->client->request('POST', '/admin/marques/'.$id.'/modifier', ['brand' => ['name' => 'Sans jeton', '_token' => 'incorrect']]);
        self::assertResponseStatusCodeSame(422);

        $this->client->request('POST', '/admin/marques/'.$id.'/supprimer', ['_token' => 'incorrect']);
        self::assertResponseRedirects('/admin/marques');
        $this->client->followRedirect();
        self::assertSelectorExists('.admin-flash-danger');
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $manager->clear();
        self::assertSame('Marque protégée', $manager->getRepository(\App\Entity\Brand::class)->find($id)->getName());

        $this->client->request('GET', '/admin/marques/'.$id.'/supprimer');
        self::assertResponseStatusCodeSame(405);
        $this->client->request('GET', '/admin/marques/999999/modifier');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/admin/marques/999999/supprimer');
        self::assertResponseStatusCodeSame(404);
    }

    public function testSliderCanBeCreatedEditedAndDeleted(): void
    {
        $this->client->request('GET', '/admin/sliders/nouveau');
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Ajouter', [
            'slider[title]' => 'Nouveau projet',
            'slider[content]' => 'Découvrez la boutique.',
            'slider[buttonText]' => 'Voir la boutique',
            'slider[buttonLink]' => '/boutique',
        ]);
        self::assertResponseRedirects('/admin/sliders');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-success', 'Slide ajouté.');
        $slider = static::getContainer()->get(SliderRepository::class)->findOneBy(['title' => 'Nouveau projet']);
        self::assertNotNull($slider);
        $id = $slider->getId();

        $this->client->request('GET', '/');
        self::assertSelectorCount(3, '[data-slider-target="slide"]');
        self::assertSelectorExists('.hero-slide a[href="/boutique"]');

        $this->client->request('GET', '/admin/sliders/'.$id.'/modifier');
        self::assertSelectorExists('input[name="slider[title]"][value="Nouveau projet"]');
        $this->client->submitForm('Enregistrer les modifications', [
            'slider[title]' => 'Projet modifié',
            'slider[content]' => 'Contactez notre équipe.',
            'slider[buttonText]' => '',
            'slider[buttonLink]' => '',
        ]);
        self::assertResponseRedirects('/admin/sliders');
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-success', 'Slide modifié.');
        $updated = static::getContainer()->get(SliderRepository::class)->find($id);
        self::assertSame('Projet modifié', $updated->getTitle());
        self::assertNull($updated->getButtonLink());
        $this->client->submit($crawler->filter(sprintf('form[action="/admin/sliders/%d/supprimer"]', $id))->form());
        self::assertResponseRedirects('/admin/sliders');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-flash-success', 'Slide supprimé.');
        self::assertNull(static::getContainer()->get(SliderRepository::class)->find($id));
    }

    public function testSliderFormRejectsMissingOrTooLongValuesAndUnsafeLinks(): void
    {
        $valid = ['slider[title]' => 'Titre valide', 'slider[content]' => 'Contenu valide'];
        $invalid = [
            ['slider[title]' => ''],
            ['slider[title]' => str_repeat('a', 256)],
            ['slider[content]' => ''],
            ['slider[content]' => str_repeat('a', 256)],
            ['slider[buttonText]' => str_repeat('a', 31)],
            ['slider[buttonLink]' => '/'.str_repeat('a', 255)],
            ['slider[buttonLink]' => 'javascript:alert(1)'],
        ];
        foreach ($invalid as $changes) {
            $this->client->request('GET', '/admin/sliders/nouveau');
            $this->client->submitForm('Ajouter', array_replace($valid, $changes));
            self::assertResponseStatusCodeSame(422);
        }
        self::assertCount(2, static::getContainer()->get(SliderRepository::class)->findAll());
    }

    public function testSliderAcceptsBoundaryLengthsAndExternalLink(): void
    {
        $this->client->request('GET', '/admin/sliders/nouveau');
        $this->client->submitForm('Ajouter', [
            'slider[title]' => str_repeat('a', 255),
            'slider[content]' => str_repeat('b', 255),
            'slider[buttonText]' => str_repeat('c', 30),
            'slider[buttonLink]' => 'https://example.test/contact',
        ]);
        self::assertResponseRedirects('/admin/sliders');
        self::assertCount(3, static::getContainer()->get(SliderRepository::class)->findAll());
    }

    public function testSliderDeleteRequiresCsrfAndPostAndUnknownSliderReturns404(): void
    {
        $id = static::getContainer()->get(SliderRepository::class)->findOneBy([])->getId();
        $this->client->request('POST', '/admin/sliders/'.$id.'/supprimer', ['_token' => 'incorrect']);
        self::assertResponseRedirects('/admin/sliders');
        $this->client->followRedirect();
        self::assertSelectorExists('.admin-flash-danger');
        self::assertNotNull(static::getContainer()->get(SliderRepository::class)->find($id));

        $this->client->request('GET', '/admin/sliders/'.$id.'/supprimer');
        self::assertResponseStatusCodeSame(405);
        $this->client->request('GET', '/admin/sliders/999999/modifier');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/admin/sliders/999999/supprimer');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAdministrationListsAndProductCounts(): void
    {
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/contacts');

        foreach (['contacts' => 2, 'sliders' => 2, 'produits' => 12, 'marques' => 3, 'categories' => 7] as $path => $rows) {
            $this->client->request('GET', '/admin/'.$path);
            self::assertResponseIsSuccessful();
            self::assertSelectorCount($rows, '.admin-table tbody tr');
            self::assertSelectorCount(5, '.admin-nav a');
        }

        $this->client->request('GET', '/admin/marques');
        self::assertSelectorTextSame('.admin-table tbody tr:first-child td:nth-child(2)', '4');

        $this->client->request('GET', '/admin/categories');
        self::assertSelectorTextSame('.admin-table tbody tr:first-child td:first-child', 'Stages');
        self::assertSelectorTextSame('.admin-table tbody tr:first-child td:nth-child(2)', '3');

        $this->client->request('POST', '/admin/produits');
        self::assertResponseStatusCodeSame(405);
    }

    public function testEmptyAdministrationList(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $manager->getConnection()->executeStatement('DELETE FROM contact');

        $this->client->request('GET', '/admin/contacts');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-table tbody', 'Aucune demande de contact.');
    }

    public function testAboutPageIsAccessibleFromTheMainNavigation(): void
    {
        $client = $this->client;
        $crawler = $client->request('GET', '/');
        $client->click($crawler->filter('.header-nav')->selectLink('À propos')->link());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('main h1', 'Notre univers');
        self::assertSelectorTextContains('main', 'boutique fictive');
        self::assertSelectorExists('.header-nav a[href="/a-propos"]:not(.is-active)');
        self::assertSelectorExists('.header-mobile-nav a[href="/a-propos"]:not(.is-active)');
        self::assertSelectorExists('footer a[href="/a-propos"]');
        self::assertSelectorExists('main a[href="/boutique"]');
    }

    public function testHomeRendersLocalUxIcons(): void
    {
        $client = $this->client;
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '.header-search svg.icon');
        self::assertSelectorCount(1, '.header-cart svg.icon');
        self::assertSelectorCount(1, '.header-mobile-menu summary svg.icon');
        self::assertSelectorCount(2, '.button-container svg.button-icon');
        self::assertSelectorTextContains('.hero-slide:first-child .button-container', 'Explorer la boutique');

        self::assertSelectorCount(4, '.infos-container .info');
        self::assertSelectorCount(4, '.infos-container svg.icon');
        self::assertSelectorCount(1, '.info-stars svg.icon');

        foreach ($client->getCrawler()->filter('svg.icon') as $icon) {
            self::assertSame('true', $icon->getAttribute('aria-hidden'));
            self::assertSame('false', $icon->getAttribute('focusable'));
            self::assertGreaterThan(0, $icon->getElementsByTagName('path')->length);
        }
    }

    public function testShopCombinesCategoryBrandAndMaximumPrice(): void
    {
        $categories = static::getContainer()->get(CategoryRepository::class);
        $brands = static::getContainer()->get(BrandRepository::class);
        $stage = $categories->findOneBy(['name' => 'Stages']);
        $brand = $brands->findOneBy(['name' => 'BeloPerf']);

        $this->client->request('GET', '/boutique');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(10, '.product-title');

        $this->client->request('GET', '/boutique', ['marque' => $brand->getId()]);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(4, '.product-title');
        self::assertSelectorExists(sprintf('option[value="%d"][selected]', $brand->getId()));

        $this->client->request('GET', '/boutique', ['categorie' => $stage->getId(), 'prixMax' => '600']);
        self::assertSelectorCount(2, '.product-title');

        $this->client->request('GET', '/boutique', [
            'categorie' => $stage->getId(),
            'marque' => $brand->getId(),
            'prixMax' => '400',
        ]);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '.product-title');
        self::assertSelectorTextContains('.product-title', 'Stage 1');
        self::assertSelectorExists('input[name="prixMax"][value="400"]');

        $this->client->request('GET', '/boutique', ['prixMax' => '0']);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(0, '.product-title');
        self::assertSelectorTextContains('.shop-empty', 'Aucun produit');
    }

    public function testShopPaginationKeepsFiltersAndAllowsReturningToTheFirstPage(): void
    {
        $crawler = $this->client->request('GET', '/boutique', [
            'categorie' => '0',
            'marque' => '0',
            'prixMax' => '1000',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(10, '.product-title');
        self::assertSelectorTextSame('.ux-pagination [aria-current="page"]', '1');
        self::assertSelectorCount(2, '.ux-pagination__item');
        self::assertSelectorCount(0, '.ux-pagination__info');
        self::assertSelectorCount(0, '.ux-pagination a[rel="prev"], .ux-pagination a[rel="next"]');
        $firstPageNames = $crawler->filter('.product-title')->each(static fn ($node) => $node->text());

        $nextLink = $crawler->filter('.ux-pagination')->selectLink('2')->link();
        parse_str(parse_url($nextLink->getUri(), PHP_URL_QUERY), $query);
        self::assertSame('0', $query['categorie']);
        self::assertSame('0', $query['marque']);
        self::assertSame('1000', $query['prixMax']);
        self::assertSame('2', $query['page']);

        $crawler = $this->client->click($nextLink);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '.product-title');
        self::assertSelectorTextSame('.product-title', 'Kit frein sport disque et étrier');
        self::assertSelectorTextSame('.ux-pagination [aria-current="page"]', '2');
        self::assertSelectorCount(0, '.ux-pagination a[rel="next"]');
        self::assertSelectorExists('input[name="prixMax"][value="1000"]');

        $crawler = $this->client->click($crawler->filter('.ux-pagination')->selectLink('1')->link());
        self::assertResponseIsSuccessful();
        self::assertSame($firstPageNames, $crawler->filter('.product-title')->each(static fn ($node) => $node->text()));
    }

    public function testShopPaginationHandlesTheLastPageAndOutOfRangePages(): void
    {
        $this->client->request('GET', '/boutique', ['page' => '2']);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(2, '.product-title');

        $this->client->request('GET', '/boutique', ['page' => '3']);
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/boutique', ['page' => '0']);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(10, '.product-title');
    }

    public function testContactSavesValidRequestWithEmailOrPhoneAndRedirects(): void
    {
        $valid = ['contact[lastName]' => 'Martin', 'contact[firstName]' => 'Élodie', 'contact[message]' => 'Une question sur le Stage 1.'];
        foreach ([['contact[email]' => 'elodie@example.test'], ['contact[phone]' => '0123456789']] as $details) {
            $this->client->request('GET', '/contact');
            $this->client->submitForm('Envoyer le message', array_replace($valid, $details));
            self::assertResponseRedirects('/contact');
            $this->client->followRedirect();
            self::assertSelectorTextContains('[role="status"]', 'Ta demande a été enregistrée');
            $this->client->request('GET', '/contact');
            self::assertSelectorCount(0, '[role="status"]');
        }
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(4, $manager->getRepository(\App\Entity\Contact::class)->count([]));
        $this->client->request('GET', '/admin/contacts');
        self::assertSelectorCount(4, '.admin-table tbody tr');
        self::assertSelectorTextContains('.admin-table', 'Élodie');
    }

    public function testContactRejectsInvalidFieldsAndMissingContactDetails(): void
    {
        $valid = ['contact[lastName]' => 'Martin', 'contact[firstName]' => 'Lucas', 'contact[email]' => 'lucas@example.test', 'contact[message]' => 'Bonjour.'];
        $invalid = [
            ['contact[lastName]' => ''], ['contact[firstName]' => ''],
            ['contact[lastName]' => 'Martin123'], ['contact[firstName]' => 'Lucas1'],
            ['contact[lastName]' => str_repeat('a', 256)], ['contact[firstName]' => str_repeat('a', 256)],
            ['contact[email]' => 'incorrect'],
            ['contact[email]' => str_repeat('a', 245).'@example.test'],
            ['contact[phone]' => '01 23 45'], ['contact[phone]' => '01234567890'],
            ['contact[message]' => ''], ['contact[message]' => str_repeat('a', 1001)],
            ['contact[email]' => '', 'contact[phone]' => ''],
        ];
        foreach ($invalid as $changes) {
            $this->client->request('GET', '/contact');
            $this->client->submitForm('Envoyer le message', array_replace($valid, $changes));
            self::assertResponseStatusCodeSame(422);
            self::assertSelectorExists('.contact-form ul li');
        }
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(2, $manager->getRepository(\App\Entity\Contact::class)->count([]));
    }

    public function testContactRejectsInvalidCsrfAndKeepsInput(): void
    {
        $this->client->request('POST', '/contact', ['contact' => [
            'lastName' => 'Martin', 'firstName' => 'Lucas', 'email' => 'lucas@example.test',
            'message' => 'Bonjour.', '_token' => 'incorrect',
        ]]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('input[name="contact[lastName]"][value="Martin"]');
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(2, $manager->getRepository(\App\Entity\Contact::class)->count([]));
    }

    public function testContactContainsRequiredFieldsAndStageSubject(): void
    {
        $this->client->request('GET', '/contact', ['sujet' => 'Stage 2']);
        self::assertResponseIsSuccessful();
        foreach (['lastName', 'firstName', 'email', 'phone', 'message'] as $name) {
            self::assertSelectorExists(sprintf('form [name="contact[%s]"]', $name));
        }
        self::assertSelectorTextContains('textarea[name="contact[message]"]', 'Stage 2');
    }

    public function testHomeLinksToExistingPagesAndCategoryFilters(): void
    {
        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.header-mobile-nav a[href="/boutique"]');
        self::assertSelectorCount(0, 'a:not([href]), a[href="#"]');
        self::assertSelectorCount(2, '[data-slider-target="slide"]');
        self::assertSelectorCount(1, '[data-action="slider#next"]');

        $this->client->click($crawler->filter('.categorie-card a')->first()->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(3, '.product-title');
    }

    public function testInternalLinksOpenExistingPages(): void
    {
        $pages = ['/', '/boutique', '/contact', '/a-propos', '/admin'];
        $visited = [];

        while ($pages !== []) {
            $url = array_shift($pages);
            if (isset($visited[$url])) {
                continue;
            }
            $visited[$url] = true;
            $crawler = $this->client->request('GET', $url);
            if ($this->client->getResponse()->isRedirect()) {
                $crawler = $this->client->followRedirect();
            }
            self::assertResponseIsSuccessful(sprintf('Lien interne inaccessible : %s', $url));

            foreach ($crawler->filter('a[href]') as $link) {
                $href = $link->getAttribute('href');
                if (str_starts_with($href, '/') && !str_starts_with($href, '//') && !isset($visited[$href])) {
                    $pages[] = $href;
                }
            }

            self::assertLessThan(100, count($visited));
        }

        self::assertArrayHasKey('/admin/produits/nouveau', $visited);
        self::assertArrayHasKey('/admin/categories/nouvelle', $visited);
        self::assertArrayHasKey('/admin/marques/nouvelle', $visited);
        self::assertArrayHasKey('/admin/sliders/nouveau', $visited);
    }
}
