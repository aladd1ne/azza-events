<?php

namespace App\Service;

use App\Entity\EventPhoto;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Saves event photos as resized WebP files, so that pictures taken with a phone stay light on mobile networks.
 */
#[AsEntityListener(event: Events::postRemove, method: 'remove', entity: EventPhoto::class)]
final readonly class EventPhotoStorage
{
    private const int MAX_SIDE = 1600;

    public function __construct(
        #[Autowire('%app.event_photo_dir%')]
        private string $directory,
        private Filesystem $filesystem,
    ) {
    }

    public function store(EventPhoto $photo): void
    {
        if (null === $file = $photo->getFile()) {
            return;
        }

        $image = imagecreatefromstring($file->getContent());
        if (false === $image) {
            throw new \RuntimeException('The uploaded photo cannot be decoded.');
        }

        // Phones store the orientation as metadata, which is lost when the image is re-encoded.
        $exif = 'image/jpeg' === $file->getMimeType() ? @exif_read_data($file->getPathname()) : false;
        $angle = match (\is_array($exif) ? $exif['Orientation'] ?? 1 : 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if (0 !== $angle) {
            $image = imagerotate($image, $angle, 0) ?: $image;
        }

        $ratio = min(1, self::MAX_SIDE / max(imagesx($image), imagesy($image)));
        if ($ratio < 1) {
            $image = imagescale($image, max(1, (int) round(imagesx($image) * $ratio)), max(1, (int) round(imagesy($image) * $ratio))) ?: $image;
        }

        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        $filename = bin2hex(random_bytes(12)).'.webp';
        $this->filesystem->mkdir($this->directory);
        if (!imagewebp($image, $this->directory.'/'.$filename, 82)) {
            throw new \RuntimeException('The uploaded photo cannot be saved.');
        }

        $this->remove($photo);
        $photo->setStoredImage($filename, imagesx($image), imagesy($image));
    }

    public function remove(EventPhoto $photo): void
    {
        if (null !== $photo->getFilename()) {
            $this->filesystem->remove($this->directory.'/'.$photo->getFilename());
        }
    }
}
