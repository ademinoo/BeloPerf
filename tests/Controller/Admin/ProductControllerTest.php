<?php

namespace App\Tests\Controller\Admin;

use App\DataFixtures\AppFixtures;
use App\DataFixtures\CategoryFixtures;
use App\DataFixtures\ProductFixtures;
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

        $token = static::getContainer()->get('security.csrf.token_manager')
            ->getToken('delete_product'.$product->getId())
            ->getValue();
        $this->client->request('POST', '/admin/produits/'.$product->getId().'/supprimer', [
            '_token' => $token,
        ]);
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
}
