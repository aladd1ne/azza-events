<?php

namespace App\Tests;

use App\Entity\AdminUser;
use App\Entity\Contact;
use App\Entity\Event;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        // Attempts counted during previous tests must not block this one.
        static::getContainer()->get('cache.rate_limiter')->clear();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    protected function createEvent(string $name, bool $active): Event
    {
        $event = (new Event())->setName($name)->setStartsOn(new \DateTimeImmutable('2026-12-27'))
            ->setLocation('Ras Angela, Bizerte')->setActive($active)
            ->setDetails([['label' => 'Parcours', 'value' => '80 km et 20 km']]);
        $this->entityManager->persist($event);
        $this->entityManager->flush();

        return $event;
    }

    protected function createContact(string $firstName, ?Event $event = null): Contact
    {
        $contact = (new Contact())->setFirstName($firstName)->setLastName('Trabelsi')
            ->setPhone('+216 20 123 456')->setCity('Bizerte')->setEvent($event);
        $this->entityManager->persist($contact);
        $this->entityManager->flush();

        return $contact;
    }

    protected function createAdmin(string $email, bool $superAdmin = false): AdminUser
    {
        $admin = (new AdminUser())->setEmail($email)->setPassword('unused')->setSuperAdmin($superAdmin);
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        return $admin;
    }

    protected function logInAsAdmin(bool $superAdmin = false): AdminUser
    {
        $admin = $this->createAdmin('admin@example.com', $superAdmin);
        $this->client->loginUser($admin);

        return $admin;
    }
}
