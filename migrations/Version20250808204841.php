<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250808204841 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE server CHANGE description description LONGTEXT DEFAULT NULL, CHANGE image image VARCHAR(255) DEFAULT NULL, CHANGE banner banner VARCHAR(255) DEFAULT NULL, CHANGE color color VARCHAR(7) DEFAULT NULL, CHANGE status status VARCHAR(50) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE server CHANGE description description LONGTEXT NOT NULL, CHANGE color color VARCHAR(50) NOT NULL, CHANGE status status VARCHAR(50) NOT NULL, CHANGE image image VARCHAR(255) NOT NULL, CHANGE banner banner VARCHAR(255) NOT NULL');
    }
}
