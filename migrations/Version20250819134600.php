<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250819134600 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307F54177093 FOREIGN KEY (room_id) REFERENCES server_room (id)');
        $this->addSql('ALTER TABLE server_room DROP FOREIGN KEY FK_F91F207B1844E6B7');
        $this->addSql('ALTER TABLE server_room ADD color VARCHAR(50) DEFAULT NULL, ADD purpose LONGTEXT DEFAULT NULL, ADD created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE step_number step_number INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE server_room ADD CONSTRAINT FK_F91F207B1844E6B7 FOREIGN KEY (server_id) REFERENCES server (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307F54177093');
        $this->addSql('ALTER TABLE server_room DROP FOREIGN KEY FK_F91F207B1844E6B7');
        $this->addSql('ALTER TABLE server_room DROP color, DROP purpose, DROP created_at, CHANGE step_number step_number INT NOT NULL');
        $this->addSql('ALTER TABLE server_room ADD CONSTRAINT FK_F91F207B1844E6B7 FOREIGN KEY (server_id) REFERENCES server (id)');
    }
}
