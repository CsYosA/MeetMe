<?php

declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260305000000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS pref_visibilite (
            id INT AUTO_INCREMENT NOT NULL,
            id_utilisateur_id INT DEFAULT NULL,
            age_min_visible INT DEFAULT NULL,
            age_max_visible INT DEFAULT NULL,
            age_min_recherche INT DEFAULT NULL,
            age_max_recherche INT DEFAULT NULL,
            distance_max INT DEFAULT NULL,
            genre_visible VARCHAR(50) DEFAULT NULL,
            genre_recherche VARCHAR(50) DEFAULT NULL,
            UNIQUE INDEX UNIQ_pref_visibilite (id_utilisateur_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE pref_visibilite ADD CONSTRAINT FK_pref_visibilite FOREIGN KEY (id_utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE');
    }


    public function down(Schema $schema): void
    
    {
        $this->addSql('DROP TABLE IF EXISTS pref_visibilite');

    }

}
