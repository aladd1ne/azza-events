<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
#[ORM\Index(fields: ['createdAt'])]
class Contact implements \Stringable
{
    /** Letters of any alphabet; rejects markup, links and invisible characters. */
    private const string NAME_PATTERN = "/^\p{L}[\p{L}\p{M} .'’-]*$/Du";
    private const string CITY_PATTERN = "/^\p{L}[\p{L}\p{M}\p{N} .,'’-]*$/Du";

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Ce champ est obligatoire.')]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(self::NAME_PATTERN, message: 'Utilisez uniquement des lettres.')]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Ce champ est obligatoire.')]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(self::NAME_PATTERN, message: 'Utilisez uniquement des lettres.')]
    private ?string $lastName = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Ce champ est obligatoire.')]
    #[Assert\Regex('/^\+?[0-9 ]{8,19}$/D', message: 'Saisissez un numéro valide, par exemple 20 123 456.')]
    private ?string $phone = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Ce champ est obligatoire.')]
    #[Assert\Length(max: 100)]
    #[Assert\Regex(self::CITY_PATTERN, message: 'Utilisez uniquement des lettres et des chiffres.')]
    private ?string $city = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email(message: 'Saisissez une adresse e-mail valide.')]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /** The form requires marketing consent, so this is also the moment it was given. */
    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** The event displayed when the visitor registered. Contacts are kept if the event is deleted. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Event $event = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): static
    {
        $this->event = $event;

        return $this;
    }
}
