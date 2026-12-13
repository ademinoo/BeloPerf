<?php

namespace App\Tests\Controller;

use App\DataFixtures\AppFixtures;
use App\DataFixtures\CategoryFixtures;
use App\DataFixtures\ContactFixtures;
use App\DataFixtures\ProductFixtures;
use App\DataFixtures\SliderFixtures;
use App\Repository\BrandRepository;
use App\Repository\CategoryRepository;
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
        self::assertSelectorTextSame('.admin-table tbody tr:first-child td:last-child', '4');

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
        self::assertSelectorCount(12, '.product-title');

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

    public function testContactContainsRequiredFieldsAndStageSubject(): void
    {
        $this->client->request('GET', '/contact', ['sujet' => 'Stage 2']);
        self::assertResponseIsSuccessful();
        foreach (['nom', 'prenom', 'email', 'telephone', 'message'] as $name) {
            self::assertSelectorExists(sprintf('form [name="%s"]', $name));
        }
        self::assertSelectorExists('input[name="sujet"][value="Stage 2"]');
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
}
