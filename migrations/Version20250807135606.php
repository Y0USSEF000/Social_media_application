<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250807135606 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE server ADD owner_id INT NOT NULL, ADD image VARCHAR(255) DEFAULT NULL, DROP owner, CHANGE description description LONGTEXT NOT NULL, CHANGE color color VARCHAR(7) NOT NULL, CHANGE status status VARCHAR(50) NOT NULL, CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE banner banner VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE server ADD CONSTRAINT FK_5A6DD5F67E3C61F9 FOREIGN KEY (owner_id) REFERENCES `user` (id)');
        $this->addSql('CREATE INDEX IDX_5A6DD5F67E3C61F9 ON server (owner_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE server DROP FOREIGN KEY FK_5A6DD5F67E3C61F9');
        $this->addSql('DROP INDEX IDX_5A6DD5F67E3C61F9 ON server');
        $this->addSql('ALTER TABLE server ADD owner VARCHAR(255) NOT NULL, DROP owner_id, DROP image, CHANGE description description LONGTEXT DEFAULT NULL, CHANGE status status VARCHAR(50) DEFAULT NULL, CHANGE color color VARCHAR(50) DEFAULT NULL, CHANGE created_at created_at DATETIME NOT NULL, CHANGE banner banner VARCHAR(255) DEFAULT NULL');
    }
}
