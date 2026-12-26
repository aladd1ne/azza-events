<?php

namespace App\Entity;

use App\Repository\AdminUserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: AdminUserRepository::class)]
#[UniqueEntity('email', message: 'Cette adresse a déjà un compte.')]
class AdminUser implements UserInterface, PasswordAuthenticatedUserInterface, \Stringable
{
    public const int PASSWORD_MIN_LENGTH = 12;
    public const int PASSWORD_MIN_STRENGTH = Assert\PasswordStrength::STRENGTH_MEDIUM;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private string $email = '';

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(options: ['default' => false])]
    private bool $superAdmin = false;

    /** Typed in the admin, never stored: only its hash is. */
    #[Assert\Length(min: self::PASSWORD_MIN_LENGTH, max: 4096)]
    #[Assert\PasswordStrength(minScore: self::PASSWORD_MIN_STRENGTH)]
    private ?string $plainPassword = null;

    public function __toString(): string
    {
        return $this->email;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserIdentifier(): string
    {
        \assert('' !== $this->email);

        return $this->email;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = mb_strtolower(trim((string) $email));

        return $this;
    }

    public function getRoles(): array
    {
        return [$this->superAdmin ? 'ROLE_SUPER_ADMIN' : 'ROLE_ADMIN'];
    }

    public function isSuperAdmin(): bool
    {
        return $this->superAdmin;
    }

    public function setSuperAdmin(bool $superAdmin): static
    {
        $this->superAdmin = $superAdmin;

        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(#[\SensitiveParameter] ?string $plainPassword): static
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    #[Assert\Callback]
    public function validatePasswordIsSet(ExecutionContextInterface $context): void
    {
        if ('' === $this->password && null === $this->plainPassword) {
            $context->buildViolation('Choisissez un mot de passe.')->atPath('plainPassword')->addViolation();
        }
    }
}
