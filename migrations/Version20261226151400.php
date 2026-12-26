<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Moves the event that was hardcoded in the template into the database.
 */
final class Version20261226151400 extends AbstractMigration
{
    private const array PHOTOS = [
        ['ultra-boreas-2025.jpg', 547, 365, "La foule des coureurs devant l'arche Ultra Boreas à Ras Angela, édition 2025"],
        ['ultra-boreas-depart.jpg', 739, 415, "Des coureurs équipés de lampes frontales derrière le ruban de départ de l'Ultra Boreas"],
    ];

    public function getDescription(): string
    {
        return 'Adds the Ultra Boreas 2026 event and its photos';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'INSERT INTO event (name, summary, starts_on, location, details, active) VALUES (?, ?, ?, ?, ?, 1)',
            ['Ultra Boreas 2026', 'Une aventure unique entre montagne et mer.', '2026-12-27', 'Ras Angela, Bizerte', '[{"label": "Parcours", "value": "80 km et 20 km"}]'],
        );
        foreach (self::PHOTOS as [$filename, $width, $height, $description]) {
            $this->addSql(
                "INSERT INTO event_photo (event_id, filename, width, height, description) SELECT id, ?, ?, ?, ? FROM event WHERE name = 'Ultra Boreas 2026'",
                [$filename, $width, $height, $description],
            );
        }
    }

    public function postUp(Schema $schema): void
    {
        $directory = \dirname(__DIR__).'/public/uploads/events';
        if (!is_dir($directory)) {
            mkdir($directory, 0o775, true);
        }
        foreach (self::PHOTOS as [$filename]) {
            copy(__DIR__.'/data/'.$filename, $directory.'/'.$filename);
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM event WHERE name = 'Ultra Boreas 2026'");
    }
}
