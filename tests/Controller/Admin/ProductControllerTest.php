<?php

namespace App\Tests\Controller\Admin;

use App\DataFixtures\AppFixtures;
use App\DataFixtures\CategoryFixtures;
use App\DataFixtures\ProductFixtures;
use App\Entity\Admin;
use App\Repository\ProductRepository;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Loader;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ProductControllerTest extends WebTestCase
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
        foreach ([AppFixtures::class, CategoryFixtures::class, ProductFixtures::class] as $fixture) {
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

    public function testProductCanBeCreatedEditedAndDeleted(): void
    {
        $formData = [
            'product[name]' => 'Produit de test',
            'product[description]' => 'Description du produit de test.',
            'product[price]' => '123.45',
            'product[note]' => '16',
            'product[family]' => 'Moteur',
            'product[brand]' => '1',
            'product[category]' => '1',
            'product[country]' => 'France',
            'product[bestSeller]' => '1',
        ];

        $this->client->request('GET', '/admin/produits/nouveau');
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Ajouter', $formData);
        self::assertResponseRedirects('/admin/produits');

        $repository = static::getContainer()->get(ProductRepository::class);
        $product = $repository->findOneBy(['name' => 'Produit de test']);
        self::assertNotNull($product);
        self::assertSame(12345, $product->getPrice());
        self::assertTrue($product->isBestSeller());

        $formData['product[name]'] = 'Produit modifié';
        $formData['product[price]'] = '99.90';
        $this->client->request('GET', '/admin/produits/'.$product->getId().'/modifier');
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Enregistrer les modifications', $formData);
        self::assertResponseRedirects('/admin/produits');

        $product = $repository->find($product->getId());
        self::assertSame('Produit modifié', $product->getName());
        self::assertSame(9990, $product->getPrice());

        $crawler = $this->client->followRedirect();
        $deleteForm = $crawler->filter('form[action="/admin/produits/'.$product->getId().'/supprimer"]')->form();
        $this->client->submit($deleteForm);
        self::assertResponseRedirects('/admin/produits');
        self::assertNull($repository->find($product->getId()));
    }

    public function testProductFormRejectsDuplicateNamesAndInvalidValues(): void
    {
        $this->client->request('GET', '/admin/produits/nouveau');
        $this->client->submitForm('Ajouter', [
            'product[name]' => 'Stage 1',
            'product[description]' => 'Description valide.',
            'product[price]' => '10.00',
            'product[note]' => '10',
            'product[family]' => 'Moteur',
            'product[brand]' => '1',
            'product[category]' => '1',
            'product[country]' => 'France',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.admin-form', 'Un produit porte déjà ce nom.');

        $this->client->request('GET', '/admin/produits/nouveau');
        $this->client->submitForm('Ajouter', [
            'product[name]' => 'Produit incomplet',
            'product[description]' => '',
            'product[price]' => '-1.00',
            'product[note]' => '21',
            'product[family]' => '',
            'product[brand]' => '',
            'product[category]' => '',
            'product[country]' => '',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.admin-form', 'Renseigne la description du produit.');
        self::assertSelectorTextContains('.admin-form', 'Le prix doit être positif ou nul.');
        self::assertSelectorTextContains('.admin-form', 'La note doit être comprise entre 0 et 20.');
        self::assertSelectorTextContains('.admin-form', 'Renseigne la famille du produit.');
        self::assertSelectorTextContains('.admin-form', 'Renseigne le pays du produit.');
    }

    public function testProductFormRejectsInvalidNumbersChoicesAndLengths(): void
    {
        $valid = [
            'name' => 'Produit à vérifier',
            'description' => 'Description du produit.',
            'price' => '12.50',
            'note' => '15',
            'family' => 'Moteur',
            'brand' => '1',
            'category' => '1',
            'country' => 'France',
        ];

        foreach ([
            ['price' => ''], ['note' => ''], ['price' => 'abc'], ['note' => '1.5'],
            ['brand' => '999999'], ['category' => '999999'],
            ['family' => 'Famille inconnue'], ['country' => 'Pays inconnu'],
            ['name' => str_repeat('a', 256)], ['description' => str_repeat('b', 1001)],
        ] as $changes) {
            $crawler = $this->client->request('GET', '/admin/produits/nouveau');
            $token = $crawler->filter('input[name="product[_token]"]')->attr('value');
            $this->client->request('POST', '/admin/produits/nouveau', [
                'product' => array_replace($valid, ['_token' => $token], $changes),
            ]);
            self::assertResponseStatusCodeSame(422);
            self::assertSelectorExists('.admin-form ul li');
        }

        self::assertSame(12, static::getContainer()->get(ProductRepository::class)->count([]));
    }

    public function testProductEditPreservesChoicesAndAcceptsMaximumLengths(): void
    {
        $repository = static::getContainer()->get(ProductRepository::class);
        $product = $repository->findOneBy(['country' => 'Allemagne', 'family' => 'Châssis']);
        $id = $product->getId();
        $this->client->request('GET', '/admin/produits/'.$id.'/modifier');
        self::assertSelectorExists('select#product_country option[value="Allemagne"][selected]');
        self::assertSelectorExists('select#product_family option[value="Châssis"][selected]');
        self::assertSelectorExists('#product_name[maxlength="255"]');
        self::assertSelectorExists('#product_description[maxlength="1000"]');

        $this->client->submitForm('Enregistrer les modifications', [
            'product[name]' => str_repeat('é', 255),
            'product[description]' => str_repeat('a', 1000),
            'product[family]' => 'Électronique',
            'product[country]' => 'Japon',
        ]);
        self::assertResponseRedirects('/admin/produits');
        static::getContainer()->get(EntityManagerInterface::class)->clear();
        $product = $repository->find($id);
        self::assertSame('Électronique', $product->getFamily());
        self::assertSame('Japon', $product->getCountry());
        self::assertSame(str_repeat('é', 255), $product->getName());
        self::assertSame(str_repeat('a', 1000), $product->getDescription());
    }

    public function testProductActionsRejectInvalidTokensAndUnknownIds(): void
    {
        $repository = static::getContainer()->get(ProductRepository::class);
        $product = $repository->findOneBy(['name' => 'Stage 1']);
        $id = $product->getId();
        $this->client->request('POST', '/admin/produits/'.$id.'/supprimer', ['_token' => 'incorrect']);
        self::assertResponseRedirects('/admin/produits');
        $this->client->followRedirect();
        self::assertSelectorExists('.admin-flash-danger');
        self::assertNotNull($repository->find($id));

        $this->client->request('GET', '/admin/produits/'.$id.'/supprimer');
        self::assertResponseStatusCodeSame(405);
        $this->client->request('GET', '/admin/produits/999999/modifier');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/admin/produits/999999/supprimer');
        self::assertResponseStatusCodeSame(404);

        foreach (['/admin/produits/nouveau', '/admin/produits/'.$id.'/modifier'] as $url) {
            $this->client->request('POST', $url, ['product' => [
                'name' => 'Produit non autorisé', 'description' => 'Description.',
                'price' => '10.00', 'note' => '10', 'family' => 'Moteur',
                'brand' => '1', 'category' => '1', 'country' => 'France', '_token' => 'incorrect',
            ]]);
            self::assertResponseStatusCodeSame(422);
        }

        static::getContainer()->get(EntityManagerInterface::class)->clear();
        self::assertNull($repository->findOneBy(['name' => 'Produit non autorisé']));
        self::assertSame('Stage 1', $repository->find($id)->getName());
        self::assertSame(12, $repository->count([]));
    }
}
