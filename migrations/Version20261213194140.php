<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213194140 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute un identifiant unique pour la connexion des administrateurs.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE admin ADD username VARCHAR(180) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_880E0D76F85E0677 ON admin (username)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_880E0D76F85E0677 ON `admin`');
        $this->addSql('ALTER TABLE `admin` DROP username');
    }
}
