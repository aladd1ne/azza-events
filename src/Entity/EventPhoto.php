<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
class EventPhoto implements \Stringable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'photos')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Event $event = null;

    #[ORM\Column(length: 100)]
    private ?string $filename = null;

    #[ORM\Column]
    private int $width = 0;

    #[ORM\Column]
    private int $height = 0;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $description = null;

    /** Uploaded in the admin, then turned into filename/width/height by EventPhotoStorage. */
    #[Assert\Image(maxSize: '20M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'], maxPixels: 60_000_000)]
    private ?UploadedFile $file = null;

    public function __toString(): string
    {
        return $this->description ?? 'Photo';
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getFilename(): ?string
    {
        return $this->filename;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    public function setStoredImage(string $filename, int $width, int $height): static
    {
        $this->filename = $filename;
        $this->width = $width;
        $this->height = $height;
        $this->file = null;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getFile(): ?UploadedFile
    {
        return $this->file;
    }

    public function setFile(?UploadedFile $file): static
    {
        $this->file = $file;

        return $this;
    }

    #[Assert\Callback]
    public function validateFile(ExecutionContextInterface $context): void
    {
        if (null === $this->filename && null === $this->file) {
            $context->buildViolation('Choisissez une photo.')->atPath('file')->addViolation();
        }
    }
}
