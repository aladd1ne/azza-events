<?php

namespace App\Tests\Command;

use App\Entity\AdminUser;
use App\Tests\DatabaseWebTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CreateSuperAdminCommandTest extends DatabaseWebTestCase
{
    private const string PASSWORD = 'Figue-Amande-Sorgho-47';

    public function testGuidesUntilTheAnswersAreValid(): void
    {
        $tester = $this->tester();
        $tester->setInputs(['not-an-email', 'Super@Example.com', 'short', 'aaaaaaaaaaaaaa', self::PASSWORD, 'different', self::PASSWORD]);
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        foreach (['not a valid e-mail', 'Too short', 'Too easy to guess', 'passwords are different'] as $message) {
            self::assertStringContainsString($message, $tester->getDisplay());
        }
        self::assertStringNotContainsString(self::PASSWORD, $tester->getDisplay());

        $admin = $this->entityManager->getRepository(AdminUser::class)->findOneBy(['email' => 'super@example.com']);
        self::assertNotNull($admin);
        self::assertTrue($admin->isSuperAdmin());
        self::assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($admin, self::PASSWORD));
    }

    public function testAsksBeforeChangingAnExistingAccount(): void
    {
        $this->createAdmin('admin@example.com');
        $tester = $this->tester();
        $tester->setInputs(['admin@example.com', 'no']);
        $tester->execute([]);

        self::assertStringContainsString('Nothing was changed', $tester->getDisplay());
        self::assertFalse($this->entityManager->getRepository(AdminUser::class)->findOneBy([])?->isSuperAdmin());
    }

    public function testNeedsATerminal(): void
    {
        $tester = $this->tester();

        self::assertSame(Command::INVALID, $tester->execute([], ['interactive' => false]));
    }

    private function tester(): CommandTester
    {
        return new CommandTester((new Application(static::$kernel))->find('app:super-admin:create'));
    }
}
