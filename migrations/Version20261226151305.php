<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the tables behind the admin.
 */
final class Version20261226151305 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creates the admin, contact, event and photo tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE admin_user (id INT AUTO_INCREMENT NOT NULL, password VARCHAR(255) NOT NULL, email VARCHAR(180) NOT NULL, UNIQUE INDEX UNIQ_AD8A54A9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contact (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, phone VARCHAR(20) NOT NULL, city VARCHAR(100) NOT NULL, email VARCHAR(180) DEFAULT NULL, created_at DATETIME NOT NULL, event_id INT DEFAULT NULL, INDEX IDX_4C62E6388B8E8428 (created_at), INDEX IDX_4C62E63871F7E88B (event_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE event (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, summary VARCHAR(255) DEFAULT NULL, starts_on DATE NOT NULL, ends_on DATE DEFAULT NULL, location VARCHAR(160) NOT NULL, details JSON NOT NULL, active TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE event_photo (id INT AUTO_INCREMENT NOT NULL, filename VARCHAR(100) NOT NULL, width INT NOT NULL, height INT NOT NULL, description VARCHAR(255) DEFAULT NULL, event_id INT NOT NULL, INDEX IDX_55AC353471F7E88B (event_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE contact ADD CONSTRAINT FK_4C62E63871F7E88B FOREIGN KEY (event_id) REFERENCES event (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE event_photo ADD CONSTRAINT FK_55AC353471F7E88B FOREIGN KEY (event_id) REFERENCES event (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE contact DROP FOREIGN KEY FK_4C62E63871F7E88B');
        $this->addSql('ALTER TABLE event_photo DROP FOREIGN KEY FK_55AC353471F7E88B');
        $this->addSql('DROP TABLE admin_user');
        $this->addSql('DROP TABLE contact');
        $this->addSql('DROP TABLE event');
        $this->addSql('DROP TABLE event_photo');
    }
}
