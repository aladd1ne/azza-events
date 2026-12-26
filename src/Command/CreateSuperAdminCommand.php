<?php

namespace App\Command;

use App\Entity\AdminUser;
use App\Repository\AdminUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\PasswordStrengthValidator;

/**
 * The password is only ever typed in a hidden prompt: as an argument, it would stay in the shell history.
 */
#[AsCommand('app:super-admin:create', 'Guides you through creating the super admin, or resetting their password')]
final readonly class CreateSuperAdminCommand
{
    public function __construct(
        private AdminUserRepository $admins,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function __invoke(SymfonyStyle $io, InputInterface $input): int
    {
        if (!$input->isInteractive()) {
            $io->error('This command asks for a password, so it must run in an interactive terminal.');

            return Command::INVALID;
        }

        $io->title('Azza: super admin');
        $io->text('The super admin manages contacts, events and the other administrator accounts.');

        $email = (string) $io->ask('E-mail address', null, self::checkEmail(...));

        $admin = $this->admins->findOneBy(['email' => $email]);
        if (null !== $admin && !$io->confirm(\sprintf('%s already has an account. Make it super admin and change its password?', $email), false)) {
            $io->warning('Nothing was changed.');

            return Command::SUCCESS;
        }

        $io->text([
            \sprintf('Choose a password of at least %d characters. A few unrelated words work well.', AdminUser::PASSWORD_MIN_LENGTH),
            'Nothing is displayed while you type.',
        ]);
        $password = (string) $io->askHidden('Password', self::checkPassword(...));
        $io->askHidden('Type the password again', static fn (?string $repeated): string => $repeated === $password
            ? $password
            : throw new \RuntimeException('The two passwords are different, try again.'));

        $admin ??= new AdminUser();
        $admin->setEmail($email)->setSuperAdmin(true);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, $password));
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $io->success(\sprintf('%s is super admin and can log in at /admin.', $email));

        return Command::SUCCESS;
    }

    private static function checkEmail(?string $email): string
    {
        $email = mb_strtolower(trim((string) $email));

        return false !== filter_var($email, \FILTER_VALIDATE_EMAIL)
            ? $email
            : throw new \RuntimeException('This is not a valid e-mail address, for example: name@example.com.');
    }

    private static function checkPassword(#[\SensitiveParameter] ?string $password): string
    {
        $password = (string) $password;
        if (mb_strlen($password) < AdminUser::PASSWORD_MIN_LENGTH) {
            throw new \RuntimeException(\sprintf('Too short: use at least %d characters.', AdminUser::PASSWORD_MIN_LENGTH));
        }
        if (PasswordStrengthValidator::estimateStrength($password) < AdminUser::PASSWORD_MIN_STRENGTH) {
            throw new \RuntimeException('Too easy to guess: mix more different letters, digits or symbols.');
        }

        return $password;
    }
}
