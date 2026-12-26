<?php

namespace App\Tests\Controller\Admin;

use App\Entity\AdminUser;
use App\Entity\Contact;
use App\Entity\Event;
use App\Tests\DatabaseWebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Hidden buttons are not a protection: these tests send the requests directly.
 */
final class PermissionTest extends DatabaseWebTestCase
{
    public function testAdminCannotManageAccounts(): void
    {
        $id = $this->logInAsAdmin()->getId();

        foreach (['/admin/admin-user', '/admin/admin-user/new', "/admin/admin-user/$id/edit"] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, $url);
        }

        $this->client->request('GET', '/admin/contact');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('a[href*="/admin/admin-user"]');
    }

    public function testOnlySuperAdminDeletesContacts(): void
    {
        $id = $this->createContact('Salma')->getId();
        $this->logInAsAdmin();

        $this->client->request('GET', '/admin/contact');
        self::assertSelectorNotExists('.action-delete');
        $this->client->request('POST', "/admin/contact/$id/delete");
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/admin/contact/batch-delete', ['batchActionName' => 'batchDelete', 'entityFqcn' => Contact::class, 'batchActionCsrfToken' => 'x', 'batchActionEntityIds' => [$id]]);
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($this->createAdmin('super@example.com', true));
        $this->client->request('GET', '/admin/contact');
        self::assertSelectorExists('.action-delete');
    }

    public function testDisplayedEventCannotBeDeleted(): void
    {
        $displayed = $this->createEvent('Ultra Boreas 2026', true);
        $this->logInAsAdmin(superAdmin: true);

        $this->client->request('POST', '/admin/event/'.$displayed->getId().'/delete');

        self::assertResponseStatusCodeSame(403);
        self::assertSame(1, $this->entityManager->getRepository(Event::class)->count());
    }

    public function testSuperAdminCreatesAnAdminWhoseWeakPasswordIsRefused(): void
    {
        $this->logInAsAdmin(superAdmin: true);
        $form = $this->client->request('GET', '/admin/admin-user/new')->filter('form[name="AdminUser"]')->form();

        $this->client->submit($form, ['AdminUser[email]' => 'Equipe@Example.com', 'AdminUser[plainPassword]' => 'aaaaaaaaaaaaaa']);
        self::assertResponseStatusCodeSame(422);

        $this->client->submit($form, ['AdminUser[email]' => 'Equipe@Example.com', 'AdminUser[plainPassword]' => 'Figue-Amande-Sorgho-47']);
        self::assertResponseRedirects();

        $admin = $this->entityManager->getRepository(AdminUser::class)->findOneBy(['email' => 'equipe@example.com']);
        self::assertNotNull($admin);
        self::assertSame(['ROLE_ADMIN'], $admin->getRoles());
        self::assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($admin, 'Figue-Amande-Sorgho-47'));
    }

    public function testSuperAdminCannotDeleteOrDemoteThemselves(): void
    {
        $id = $this->logInAsAdmin(superAdmin: true)->getId();

        $this->client->request('POST', "/admin/admin-user/$id/delete");
        self::assertResponseStatusCodeSame(403);

        $form = $this->client->request('GET', "/admin/admin-user/$id/edit")->filter('form[name="AdminUser"]')->form();
        $values = $form->getPhpValues();
        unset($values['AdminUser']['superAdmin']);
        $this->client->request('POST', $form->getUri(), $values);
        self::assertResponseRedirects();

        $this->entityManager->clear();
        self::assertTrue($this->entityManager->find(AdminUser::class, $id)?->isSuperAdmin());
    }
}
