<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Event;
use App\Tests\DatabaseWebTestCase;
use OpenSpout\Reader\XLSX\Reader;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminTest extends DatabaseWebTestCase
{
    protected function tearDown(): void
    {
        (new Filesystem())->remove(static::getContainer()->getParameter('app.event_photo_dir'));
        parent::tearDown();
    }

    #[TestWith(['/admin'])]
    #[TestWith(['/admin/contact'])]
    #[TestWith(['/admin/contact/export'])]
    #[TestWith(['/admin/event'])]
    #[TestWith(['/admin/admin-user'])]
    #[TestWith(['/admin/qr-code'])]
    #[TestWith(['/admin/qr-code/image.png'])]
    public function testVisitorsAreSentToTheLoginPage(string $url): void
    {
        $this->client->request('GET', $url);

        self::assertResponseRedirects('/admin/login');
    }

    public function testAdminLogsInWithPassword(): void
    {
        $admin = $this->createAdmin('admin@example.com');
        $admin->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($admin, 'correct horse battery'));
        $this->entityManager->flush();

        $form = $this->client->request('GET', '/admin/login')->filter('form')->form(['_username' => 'admin@example.com', '_password' => 'wrong']);
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/login');

        $form = $this->client->followRedirect()->filter('form')->form(['_username' => 'admin@example.com', '_password' => 'correct horse battery']);
        $this->client->submit($form);
        self::assertResponseRedirects('/admin');
    }

    public function testListsContactsAndExportsTheFilteredList(): void
    {
        $marathon = $this->createEvent('Ultra Boreas 2026', true);
        $this->createContact('=1+1', $marathon);
        $this->createContact('Salma', $this->createEvent('Foire de Tunis', false));
        $this->logInAsAdmin();

        $this->client->request('GET', '/admin/contact');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'Salma');
        self::assertCount(3, $this->export());

        $crawler = $this->client->request('GET', '/admin/contact?'.http_build_query([
            'filters' => ['event' => ['comparison' => '=', 'value' => $marathon->getId()]],
        ]));
        self::assertSelectorTextNotContains('table', 'Salma');

        $rows = $this->export();
        self::assertCount(2, $rows);
        self::assertSame(['=1+1', 'Trabelsi', '+216 20 123 456', '', 'Bizerte', 'Ultra Boreas 2026'], \array_slice($rows[1], 0, 6));
    }

    public function testCreatesTheNextEventWithItsGalleryAndDisplaysIt(): void
    {
        $previous = $this->createEvent('Ultra Boreas 2026', true);
        $this->logInAsAdmin();

        $photo = tempnam(sys_get_temp_dir(), 'photo');
        $image = imagecreatetruecolor(2400, 1200);
        imagejpeg($image, $photo);

        $form = $this->client->request('GET', '/admin/event/new')->filter('form[name="Event"]')->form();
        $values = $form->getPhpValues();
        $values['Event'] = [
            'name' => 'Foire de Tunis',
            'startsOn' => '2027-03-05',
            'endsOn' => '2027-03-14',
            'location' => 'Parc du Kram',
            'active' => '1',
            'details' => [['label' => 'Stand', 'value' => 'Hall 2']],
            'photos' => [['description' => 'Notre stand']],
        ] + $values['Event'];
        $this->client->request('POST', $form->getUri(), $values, ['Event' => ['photos' => [['file' => new UploadedFile($photo, 'IMG_1.jpg', 'image/jpeg', test: true)]]]]);
        self::assertResponseRedirects();

        $this->entityManager->clear();
        self::assertFalse($this->entityManager->find(Event::class, $previous->getId())?->isActive());

        $this->client->request('GET', '/');
        self::assertSelectorTextSame('#evenement h2', 'Foire de Tunis');
        self::assertSelectorTextContains('#evenement dl', 'Du 5 mars 2027 au 14 mars 2027');
        self::assertSelectorTextContains('#evenement dl', 'Hall 2');
        self::assertSelectorExists('#evenement img[alt="Notre stand"][width="1600"][height="800"]');

        $event = $this->entityManager->getRepository(Event::class)->findOneBy(['active' => true]);
        self::assertNotNull($event);
        $file = static::getContainer()->getParameter('app.event_photo_dir').'/'.$event->getPhotos()[0]?->getFilename();
        self::assertFileExists($file);

        $this->client->request('GET', '/admin/event/'.$event->getId().'/edit');
        self::assertResponseIsSuccessful();

        $this->entityManager->remove($event);
        $this->entityManager->flush();
        self::assertFileDoesNotExist($file);
    }

    public function testOffersTheQrCodeOfThePublicAddress(): void
    {
        $this->logInAsAdmin();
        $this->client->setServerParameter('HTTP_HOST', 'events.example.com');

        $this->client->request('GET', '/admin/qr-code');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a[href="http://events.example.com/#inscription"]');
        self::assertSelectorNotExists('.alert-warning');

        $this->client->clickLink('Télécharger en PNG');
        self::assertResponseHeaderSame('Content-Type', 'image/png');
        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=qr-code-azza.png');

        $this->client->request('GET', '/admin/qr-code/affiche');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.poster__code');
    }

    public function testRejectsFilesThatAreNotPhotos(): void
    {
        $this->logInAsAdmin();
        $file = tempnam(sys_get_temp_dir(), 'fake');
        file_put_contents($file, '<?php echo 1;');

        $form = $this->client->request('GET', '/admin/event/new')->filter('form[name="Event"]')->form();
        $values = $form->getPhpValues();
        $values['Event'] = ['name' => 'Test', 'startsOn' => '2027-03-05', 'location' => 'Tunis', 'photos' => [['description' => '']]] + $values['Event'];
        $this->client->request('POST', $form->getUri(), $values, ['Event' => ['photos' => [['file' => new UploadedFile($file, 'photo.jpg', 'image/jpeg', test: true)]]]]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->entityManager->getRepository(Event::class)->count());
    }

    /**
     * Follows the export button of the current page and reads the file it returns.
     *
     * @return list<array<mixed>>
     */
    private function export(): array
    {
        $this->client->click($this->client->getCrawler()->filter('a.action-export')->link());
        self::assertResponseIsSuccessful();

        $path = tempnam(sys_get_temp_dir(), 'export');
        file_put_contents($path, $this->client->getInternalResponse()->getContent());
        $reader = new Reader();
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
        }
        $reader->close();

        return $rows;
    }
}
