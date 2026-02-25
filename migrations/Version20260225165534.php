<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260225165534 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_notification (id INT AUTO_INCREMENT NOT NULL, message VARCHAR(255) NOT NULL, lien VARCHAR(255) NOT NULL, est_lu TINYINT NOT NULL, date_creation DATETIME NOT NULL, user_id INT NOT NULL, INDEX IDX_7DDA6C4BA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE app_notification ADD CONSTRAINT FK_7DDA6C4BA76ED395 FOREIGN KEY (user_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE utilisateur ADD derniere_activite_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE app_notification DROP FOREIGN KEY FK_7DDA6C4BA76ED395');
        $this->addSql('DROP TABLE app_notification');
        $this->addSql('ALTER TABLE utilisateur DROP derniere_activite_at');
    }
}
