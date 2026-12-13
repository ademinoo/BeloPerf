<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213203005 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Autorise les noms de produits de 255 caractères.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product CHANGE name name VARCHAR(255) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE product CHANGE name name VARCHAR(150) NOT NULL');
    }
}
