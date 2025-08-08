<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250808152141 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE social_link DROP FOREIGN KEY FK_79BD4A95A76ED395');
        $this->addSql('DROP INDEX IDX_79BD4A95A76ED395 ON social_link');
        $this->addSql('ALTER TABLE social_link ADD application VARCHAR(255) NOT NULL, ADD user VARCHAR(255) NOT NULL, DROP user_id, DROP app');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE social_link ADD user_id INT NOT NULL, ADD app VARCHAR(100) NOT NULL, DROP application, DROP user');
        $this->addSql('ALTER TABLE social_link ADD CONSTRAINT FK_79BD4A95A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_79BD4A95A76ED395 ON social_link (user_id)');
    }
}
