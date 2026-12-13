<?php

namespace App\Tests\Controller;

use App\Entity\Admin;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SecurityControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->client->disableReboot();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $this->admin = (new Admin())
            ->setEmail('admin@example.test')
            ->setUsername('admin')
            ->setRoles(['ROLE_ADMIN']);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $this->admin->setPassword($hasher->hashPassword($this->admin, 'Test-password-123'));
        $entityManager->persist($this->admin);
        $entityManager->flush();
    }

    public function testAdministrationRequiresLogin(): void
    {
        foreach (['/admin', '/admin/contacts', '/admin/sliders', '/admin/produits', '/admin/marques', '/admin/categories', '/admin/categories/nouvelle'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('/admin/connexion');
        }

        $this->client->request('POST', '/admin/categories/1/supprimer');
        self::assertResponseRedirects('/admin/connexion');
        $this->client->request('GET', '/admin/connexion');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_username"][type="text"]');
        self::assertSelectorExists('input[name="_password"][type="password"]');
        self::assertSelectorExists('input[name="_csrf_token"]');
    }

    public function testLoginAndLogoutProtectTheSession(): void
    {
        $this->client->request('GET', '/admin/connexion');
        $this->client->submitForm('Se connecter', [
            '_username' => 'admin',
            '_password' => 'Test-password-123',
        ]);
        self::assertResponseRedirects('/admin');
        $this->client->followRedirect();
        self::assertResponseRedirects('/admin/contacts');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-topbar', 'admin');
        self::assertSelectorCount(1, '.admin-nav a[aria-current="page"]');

        $this->client->request('GET', '/admin/connexion');
        self::assertResponseRedirects('/admin');
        $this->client->request('GET', '/admin/contacts');
        $this->client->submitForm('Se déconnecter');
        self::assertResponseRedirects('/admin/connexion');
        $this->client->request('GET', '/admin/contacts');
        self::assertResponseRedirects('/admin/connexion');
    }

    public function testWrongPasswordDoesNotOpenAdministration(): void
    {
        $this->client->request('GET', '/admin/connexion');
        $this->client->submitForm('Se connecter', [
            '_username' => 'admin',
            '_password' => 'wrong-password',
        ]);
        self::assertResponseRedirects('/admin/connexion');
        $this->client->followRedirect();
        self::assertSelectorExists('[role="alert"]');
        self::assertInputValueSame('_username', 'admin');
        self::assertInputValueSame('_password', '');
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/connexion');
    }

    public function testLoginRejectsInvalidCsrfToken(): void
    {
        $this->client->request('GET', '/admin/connexion');
        $this->client->submitForm('Se connecter', [
            '_username' => 'admin',
            '_password' => 'Test-password-123',
            '_csrf_token' => 'invalid-token',
        ]);
        self::assertResponseRedirects('/admin/connexion');
        $this->client->followRedirect();
        self::assertSelectorExists('[role="alert"]');
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/connexion');
    }

    public function testUserWithoutAdminRoleIsForbidden(): void
    {
        $this->admin->setRoles(['ROLE_USER']);
        static::getContainer()->get(EntityManagerInterface::class)->flush();
        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/admin/contacts');
        self::assertResponseStatusCodeSame(403);
    }

    public function testLogoutRejectsInvalidCsrfToken(): void
    {
        $this->client->loginUser($this->admin);
        $this->client->request('POST', '/admin/deconnexion', ['_csrf_token' => 'invalid-token']);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/admin/contacts');
        self::assertResponseIsSuccessful();
    }
}
