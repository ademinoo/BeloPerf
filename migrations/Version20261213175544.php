<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213175544 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adapte les longueurs du titre et du texte de bouton des slides au TP4';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE slider CHANGE title title VARCHAR(255) NOT NULL, CHANGE button_text button_text VARCHAR(30) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE slider CHANGE title title VARCHAR(150) NOT NULL, CHANGE button_text button_text VARCHAR(100) DEFAULT NULL');
    }
}
