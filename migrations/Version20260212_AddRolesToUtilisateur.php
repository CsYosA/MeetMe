<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour ajouter le champ roles à la table utilisateur
 */
final class Version20260212_AddRolesToUtilisateur extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout du champ roles (JSON) à la table utilisateur pour gérer les rôles (ROLE_USER, ROLE_MODERATOR)';
    }

    public function up(Schema $schema): void
    {
        // Ajouter la colonne roles de type JSON avec valeur par défaut
        $this->addSql('ALTER TABLE utilisateur ADD roles JSON NOT NULL');

        // Mettre à jour tous les utilisateurs existants avec le rôle par défaut
        $this->addSql('UPDATE utilisateur SET roles = JSON_ARRAY("ROLE_USER")');
    }

    public function down(Schema $schema): void
    {
        // Supprimer la colonne roles
        $this->addSql('ALTER TABLE utilisateur DROP roles');
    }
}
