<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Accounts created before roles existed had every right, so they keep them.
 */
final class Version20261226152057 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Separates the super admin from the other administrators';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE admin_user ADD super_admin TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('UPDATE admin_user SET super_admin = 1');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE admin_user DROP super_admin');
    }
}
