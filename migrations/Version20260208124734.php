<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260208124734 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
           $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['blocage', 'utilisateur'])) {
            return;
        }
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE blocage (id INT AUTO_INCREMENT NOT NULL, id_blocage INT NOT NULL, actif TINYINT DEFAULT NULL, date_blocage DATE DEFAULT NULL, raison VARCHAR(500) DEFAULT NULL, bloqueur_id_id INT NOT NULL, bloque_id_id INT NOT NULL, INDEX IDX_92F33C4290462805 (bloqueur_id_id), INDEX IDX_92F33C425BC697B2 (bloque_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE centre_interet (id INT AUTO_INCREMENT NOT NULL, id_centre INT NOT NULL, libelle VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE conversation (id INT AUTO_INCREMENT NOT NULL, id_conversation INT NOT NULL, archive VARCHAR(10000) DEFAULT NULL, id_match_id INT NOT NULL, UNIQUE INDEX UNIQ_8A8E26E97A654043 (id_match_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE `like` (id INT AUTO_INCREMENT NOT NULL, id_like INT NOT NULL, date_like DATE DEFAULT NULL, source_user_id_id INT NOT NULL, target_user_id_id INT NOT NULL, INDEX IDX_AC6340B3E132142B (source_user_id_id), INDEX IDX_AC6340B3AF6ABD9E (target_user_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE matchs (id INT AUTO_INCREMENT NOT NULL, id_match INT NOT NULL, actif TINYINT DEFAULT NULL, date_match DATE DEFAULT NULL, user_a_id_id INT NOT NULL, user_b_id_id INT NOT NULL, INDEX IDX_6B1E6041AC1E554D (user_a_id_id), INDEX IDX_6B1E60419DF64FD0 (user_b_id_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE message (id INT AUTO_INCREMENT NOT NULL, id_message INT NOT NULL, auteur_id INT NOT NULL, contenu VARCHAR(10000) DEFAULT NULL, type_message VARCHAR(255) DEFAULT NULL, statut VARCHAR(255) DEFAULT NULL, date_envoi DATE DEFAULT NULL, id_conversation_id INT NOT NULL, INDEX IDX_B6BD307FE0F2C01E (id_conversation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE photo (id INT AUTO_INCREMENT NOT NULL, id_photo INT NOT NULL, url VARCHAR(500) DEFAULT NULL, ordre INT DEFAULT NULL, profil_id INT NOT NULL, id_profil_id INT NOT NULL, INDEX IDX_14B78418275ED078 (profil_id), INDEX IDX_14B78418A76B6C5F (id_profil_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE pref_notification (id INT AUTO_INCREMENT NOT NULL, id_notif INT NOT NULL, email_active TINYINT DEFAULT NULL, push_active TINYINT DEFAULT NULL, id_utilisateur_id INT NOT NULL, UNIQUE INDEX UNIQ_1A40C4A2C6EE5C49 (id_utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE profil (id INT AUTO_INCREMENT NOT NULL, id_profil INT NOT NULL, age INT DEFAULT NULL, genre VARCHAR(255) DEFAULT NULL, ville VARCHAR(255) DEFAULT NULL, quarteir VARCHAR(255) DEFAULT NULL, bio VARCHAR(500) DEFAULT NULL, id_utilisateur_id INT NOT NULL, UNIQUE INDEX UNIQ_E6D6B297C6EE5C49 (id_utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE profil_centre_interet (profil_id INT NOT NULL, centre_interet_id INT NOT NULL, INDEX IDX_CB1BDDC9275ED078 (profil_id), INDEX IDX_CB1BDDC955BBC1E1 (centre_interet_id), PRIMARY KEY (profil_id, centre_interet_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, id_utilisateur INT NOT NULL, email VARCHAR(255) NOT NULL, pseudo VARCHAR(255) NOT NULL, mdp VARCHAR(255) NOT NULL, etat_compte VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE blocage ADD CONSTRAINT FK_92F33C4290462805 FOREIGN KEY (bloqueur_id_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE blocage ADD CONSTRAINT FK_92F33C425BC697B2 FOREIGN KEY (bloque_id_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE conversation ADD CONSTRAINT FK_8A8E26E97A654043 FOREIGN KEY (id_match_id) REFERENCES matchs (id)');
        $this->addSql('ALTER TABLE `like` ADD CONSTRAINT FK_AC6340B3E132142B FOREIGN KEY (source_user_id_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE `like` ADD CONSTRAINT FK_AC6340B3AF6ABD9E FOREIGN KEY (target_user_id_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE matchs ADD CONSTRAINT FK_6B1E6041AC1E554D FOREIGN KEY (user_a_id_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE matchs ADD CONSTRAINT FK_6B1E60419DF64FD0 FOREIGN KEY (user_b_id_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE message ADD CONSTRAINT FK_B6BD307FE0F2C01E FOREIGN KEY (id_conversation_id) REFERENCES conversation (id)');
        $this->addSql('ALTER TABLE photo ADD CONSTRAINT FK_14B78418275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id)');
        $this->addSql('ALTER TABLE photo ADD CONSTRAINT FK_14B78418A76B6C5F FOREIGN KEY (id_profil_id) REFERENCES profil (id)');
        $this->addSql('ALTER TABLE pref_notification ADD CONSTRAINT FK_1A40C4A2C6EE5C49 FOREIGN KEY (id_utilisateur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE profil ADD CONSTRAINT FK_E6D6B297C6EE5C49 FOREIGN KEY (id_utilisateur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE profil_centre_interet ADD CONSTRAINT FK_CB1BDDC9275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE profil_centre_interet ADD CONSTRAINT FK_CB1BDDC955BBC1E1 FOREIGN KEY (centre_interet_id) REFERENCES centre_interet (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
           $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['blocage', 'utilisateur'])) {
            return;
        }
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE blocage DROP FOREIGN KEY FK_92F33C4290462805');
        $this->addSql('ALTER TABLE blocage DROP FOREIGN KEY FK_92F33C425BC697B2');
        $this->addSql('ALTER TABLE conversation DROP FOREIGN KEY FK_8A8E26E97A654043');
        $this->addSql('ALTER TABLE `like` DROP FOREIGN KEY FK_AC6340B3E132142B');
        $this->addSql('ALTER TABLE `like` DROP FOREIGN KEY FK_AC6340B3AF6ABD9E');
        $this->addSql('ALTER TABLE matchs DROP FOREIGN KEY FK_6B1E6041AC1E554D');
        $this->addSql('ALTER TABLE matchs DROP FOREIGN KEY FK_6B1E60419DF64FD0');
        $this->addSql('ALTER TABLE message DROP FOREIGN KEY FK_B6BD307FE0F2C01E');
        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY FK_14B78418275ED078');
        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY FK_14B78418A76B6C5F');
        $this->addSql('ALTER TABLE pref_notification DROP FOREIGN KEY FK_1A40C4A2C6EE5C49');
        $this->addSql('ALTER TABLE profil DROP FOREIGN KEY FK_E6D6B297C6EE5C49');
        $this->addSql('ALTER TABLE profil_centre_interet DROP FOREIGN KEY FK_CB1BDDC9275ED078');
        $this->addSql('ALTER TABLE profil_centre_interet DROP FOREIGN KEY FK_CB1BDDC955BBC1E1');
        $this->addSql('DROP TABLE blocage');
        $this->addSql('DROP TABLE centre_interet');
        $this->addSql('DROP TABLE conversation');
        $this->addSql('DROP TABLE `like`');
        $this->addSql('DROP TABLE matchs');
        $this->addSql('DROP TABLE message');
        $this->addSql('DROP TABLE photo');
        $this->addSql('DROP TABLE pref_notification');
        $this->addSql('DROP TABLE profil');
        $this->addSql('DROP TABLE profil_centre_interet');
        $this->addSql('DROP TABLE utilisateur');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
