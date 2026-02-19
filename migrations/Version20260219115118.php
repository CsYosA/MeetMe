<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260219115118 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE signalement (id INT AUTO_INCREMENT NOT NULL, motif VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, date_creation DATE NOT NULL, statut VARCHAR(50) NOT NULL, decision_moderateur VARCHAR(50) DEFAULT NULL, motif_admin LONGTEXT DEFAULT NULL, auteur_id INT DEFAULT NULL, cible_id INT DEFAULT NULL, INDEX IDX_F4B5511460BB6FE6 (auteur_id), INDEX IDX_F4B55114A96E5E09 (cible_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT FK_F4B5511460BB6FE6 FOREIGN KEY (auteur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE signalement ADD CONSTRAINT FK_F4B55114A96E5E09 FOREIGN KEY (cible_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY `FK_14B78418275ED078`');
        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY `FK_14B78418A76B6C5F`');
        $this->addSql('ALTER TABLE photo ADD CONSTRAINT FK_14B78418275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id_profil)');
        $this->addSql('ALTER TABLE photo ADD CONSTRAINT FK_14B78418A76B6C5F FOREIGN KEY (id_profil_id) REFERENCES profil (id_profil)');
        $this->addSql('ALTER TABLE profil MODIFY id INT NOT NULL');
        $this->addSql('ALTER TABLE profil DROP id, CHANGE id_profil id_profil INT AUTO_INCREMENT NOT NULL, DROP PRIMARY KEY, ADD PRIMARY KEY (id_profil)');
        $this->addSql('ALTER TABLE profil_centre_interet DROP FOREIGN KEY `FK_CB1BDDC9275ED078`');
        $this->addSql('ALTER TABLE profil_centre_interet ADD CONSTRAINT FK_CB1BDDC9275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id_profil) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE utilisateur ADD inscription_decision_at DATETIME DEFAULT NULL, ADD inscription_decision_by VARCHAR(255) DEFAULT NULL, ADD inscription_motif LONGTEXT DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1D1C63B386CC499D ON utilisateur (pseudo)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE signalement DROP FOREIGN KEY FK_F4B5511460BB6FE6');
        $this->addSql('ALTER TABLE signalement DROP FOREIGN KEY FK_F4B55114A96E5E09');
        $this->addSql('DROP TABLE signalement');
        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY FK_14B78418275ED078');
        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY FK_14B78418A76B6C5F');
        $this->addSql('ALTER TABLE photo ADD CONSTRAINT `FK_14B78418275ED078` FOREIGN KEY (profil_id) REFERENCES profil (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE photo ADD CONSTRAINT `FK_14B78418A76B6C5F` FOREIGN KEY (id_profil_id) REFERENCES profil (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('ALTER TABLE profil MODIFY id_profil INT NOT NULL');
        $this->addSql('ALTER TABLE profil ADD id INT AUTO_INCREMENT NOT NULL, CHANGE id_profil id_profil INT NOT NULL, DROP PRIMARY KEY, ADD PRIMARY KEY (id)');
        $this->addSql('ALTER TABLE profil_centre_interet DROP FOREIGN KEY FK_CB1BDDC9275ED078');
        $this->addSql('ALTER TABLE profil_centre_interet ADD CONSTRAINT `FK_CB1BDDC9275ED078` FOREIGN KEY (profil_id) REFERENCES profil (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('DROP INDEX UNIQ_1D1C63B386CC499D ON utilisateur');
        $this->addSql('ALTER TABLE utilisateur DROP inscription_decision_at, DROP inscription_decision_by, DROP inscription_motif');
    }
}
