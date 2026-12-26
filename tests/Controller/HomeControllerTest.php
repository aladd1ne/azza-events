<?php

namespace App\Tests\Controller;

use App\Entity\Contact;
use App\Tests\DatabaseWebTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;

final class HomeControllerTest extends DatabaseWebTestCase
{
    use ClockSensitiveTrait;

    private const array VALID = [
        'contact[firstName]' => 'Amine',
        'contact[lastName]' => 'Trabelsi',
        'contact[phone]' => '20 123 456',
        'contact[city]' => 'Bizerte',
        'contact[consent]' => '1',
    ];

    public function testShowsOnlyTheActiveEvent(): void
    {
        $this->createEvent('Foire de Tunis', false);
        $this->createEvent('Ultra Boreas 2026', true);

        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('#evenement h2', 'Ultra Boreas 2026');
        self::assertSelectorTextSame('#evenement time[datetime="2026-12-27"]', 'Dimanche 27 décembre 2026');
        self::assertSelectorTextContains('#evenement dl', '80 km et 20 km');
        self::assertSelectorTextContains('#histoire', '1996');
        self::assertSelectorNotExists('[name="contact[consent]"][checked]');
    }

    public function testShowsTheStoresOnTheMap(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertSame(['Bizerte', 'Ras Jebel', 'Mnihla'], $crawler->filter('#magasins .stores__name')->each(static fn (Crawler $name): string => $name->text()));
        self::assertCount(2, $crawler->filter('#magasins .stores__arrow'));
        self::assertSelectorExists('nav a[href="#magasins"]');
    }

    public function testHidesTheEventSectionWhenNothingIsActive(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('#evenement');
        self::assertSelectorNotExists('a[href="#evenement"]');
    }

    public function testSavesTheContactWithTheCurrentEvent(): void
    {
        $this->createEvent('Ultra Boreas 2026', true);

        $this->openForm();
        $this->client->submitForm('Rester informé', self::VALID);

        self::assertResponseRedirects('/#inscription', 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.form--done', 'vos coordonnées sont enregistrées');

        $contacts = $this->entityManager->getRepository(Contact::class)->findAll();
        self::assertCount(1, $contacts);
        self::assertSame('Amine', $contacts[0]->getFirstName());
        self::assertNull($contacts[0]->getEmail());
        self::assertSame('Ultra Boreas 2026', (string) $contacts[0]->getEvent());
    }

    public function testHasNoHiddenTextFieldThatBrowsersCouldAutofill(): void
    {
        $this->client->request('GET', '/');

        self::assertSelectorCount(1, '.form__trap input');
        self::assertSelectorExists('.form__trap input[type="checkbox"]:not([checked])');
    }

    public function testSubmittedContactAppearsInTheBackOffice(): void
    {
        $this->createEvent('Ultra Boreas 2026', true);
        $this->openForm();
        $this->client->submitForm('Rester informé', self::VALID);
        self::assertResponseRedirects('/#inscription', 303);

        $this->logInAsAdmin();
        $this->client->request('GET', '/admin/contact');

        self::assertResponseIsSuccessful();
        foreach (['Amine', 'Trabelsi', '20 123 456', 'Bizerte', 'Ultra Boreas 2026'] as $value) {
            self::assertSelectorTextContains('table tbody', $value);
        }
    }

    public function testAnotherPersonCanRegisterAfterTheConfirmation(): void
    {
        $this->openForm();
        $this->client->submitForm('Rester informé', self::VALID);
        $link = $this->client->followRedirect()->selectLink('Inscrire une autre personne');

        // Same address as the current page: the browser would scroll instead of loading the form.
        self::assertSame('/?nouveau=1#inscription', $link->attr('href'));

        $this->client->click($link->link());
        self::assertSelectorExists('[data-contact-form]');
        self::assertSelectorNotExists('.form--done');
        self::assertInputValueSame('contact[firstName]', '');
    }

    public function testRejectsInvalidDataAndMissingConsent(): void
    {
        $this->openForm();
        $this->client->submitForm('Rester informé', ['contact[phone]' => 'abc', 'contact[consent]' => false] + self::VALID);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#contact_phone-error', 'numéro valide');
        self::assertSelectorTextContains('#consent-error', 'Votre accord est nécessaire');
        self::assertSame(0, $this->entityManager->getRepository(Contact::class)->count());
    }

    public function testRefusesBotsWithoutPretendingToSave(): void
    {
        $this->openForm();
        $this->client->submitForm('Rester informé', ['contact[trap]' => '1'] + self::VALID);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.form__status', "n'a pas pu être enregistrée");
        self::assertSelectorNotExists('.form--done');
        self::assertSame(0, $this->entityManager->getRepository(Contact::class)->count());
    }

    #[TestWith(['contact[firstName]', '<script>alert(1)</script>', '#contact_firstName-error'])]
    #[TestWith(['contact[lastName]', 'Gagnez sur https://spam.example', '#contact_lastName-error'])]
    #[TestWith(['contact[city]', "Tu\u{202E}nis", '#contact_city-error'])]
    #[TestWith(['contact[phone]', "20123456' OR 1=1", '#contact_phone-error'])]
    public function testRejectsScriptsLinksAndHiddenCharacters(string $field, string $value, string $error): void
    {
        $this->openForm();
        $this->client->submitForm('Rester informé', [$field => $value] + self::VALID);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextNotContains($error, 'obligatoire');
        self::assertNotSame('', $this->client->getCrawler()->filter($error)->text());
        self::assertSelectorNotExists('main script');
        self::assertSame(0, $this->entityManager->getRepository(Contact::class)->count());
    }

    #[TestWith(['أمين', 'الطرابلسي', 'بنزرت'])]
    #[TestWith(['Anne-Zoé', "N'Diaye", 'Tunis 1002'])]
    public function testAcceptsRealNames(string $firstName, string $lastName, string $city): void
    {
        $this->openForm();
        $this->client->submitForm('Rester informé', ['contact[firstName]' => $firstName, 'contact[lastName]' => $lastName, 'contact[city]' => $city] + self::VALID);

        self::assertResponseStatusCodeSame(303);
    }

    public function testRefusesInstantAndForgedSubmissions(): void
    {
        $clock = static::mockTime();
        $this->client->request('GET', '/');
        $this->client->submitForm('Rester informé', self::VALID);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.form__status', 'trop rapide');

        $clock->sleep(10);
        $this->client->submitForm('Rester informé', ['_form_token' => '1.forged'] + self::VALID);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.form__status', 'expiré');
        self::assertSame(0, $this->entityManager->getRepository(Contact::class)->count());

        // A person who was refused can simply send again.
        $clock->sleep(10);
        $this->client->submitForm('Rester informé', self::VALID);
        self::assertResponseStatusCodeSame(303);
    }

    public function testLimitsTheNumberOfSubmissions(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $this->client->request('POST', '/', ['contact' => ['firstName' => 'Bot']]);
            self::assertResponseStatusCodeSame(422);
        }

        $this->client->request('POST', '/', ['contact' => ['firstName' => 'Bot']]);
        self::assertResponseStatusCodeSame(429);
    }

    public function testSendsSecurityHeaders(): void
    {
        $this->client->request('GET', '/');

        $policy = (string) $this->client->getResponse()->headers->get('Content-Security-Policy');
        self::assertStringNotContainsString('unsafe', $policy);
        self::assertStringContainsString("frame-ancestors 'none'", $policy);
        self::assertMatchesRegularExpression("/script-src [^;]*'nonce-/", $policy);
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
    }

    /** Loads the page, then waits the time a person needs to fill in the form. */
    private function openForm(): void
    {
        $clock = static::mockTime();
        $this->client->request('GET', '/');
        $clock->sleep(20);
    }
}
