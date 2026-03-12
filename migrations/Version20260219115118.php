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
        return 'Create signalement table and backfill missing moderation columns safely';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['signalement'])) {
            $this->addSql('CREATE TABLE signalement (id INT AUTO_INCREMENT NOT NULL, motif VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, date_creation DATE NOT NULL, statut VARCHAR(50) NOT NULL, decision_moderateur VARCHAR(50) DEFAULT NULL, motif_admin LONGTEXT DEFAULT NULL, auteur_id INT DEFAULT NULL, cible_id INT DEFAULT NULL, INDEX IDX_F4B5511460BB6FE6 (auteur_id), INDEX IDX_F4B55114A96E5E09 (cible_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
            $this->addSql('ALTER TABLE signalement ADD CONSTRAINT FK_F4B5511460BB6FE6 FOREIGN KEY (auteur_id) REFERENCES utilisateur (id)');
            $this->addSql('ALTER TABLE signalement ADD CONSTRAINT FK_F4B55114A96E5E09 FOREIGN KEY (cible_id) REFERENCES utilisateur (id)');
        }

        $utilisateurTable = $schemaManager->introspectTable('utilisateur');

        if (!$utilisateurTable->hasColumn('inscription_decision_at')) {
            $this->addSql('ALTER TABLE utilisateur ADD inscription_decision_at DATETIME DEFAULT NULL');
        }

        if (!$utilisateurTable->hasColumn('inscription_decision_by')) {
            $this->addSql('ALTER TABLE utilisateur ADD inscription_decision_by VARCHAR(255) DEFAULT NULL');
        }

        if (!$utilisateurTable->hasColumn('inscription_motif')) {
            $this->addSql('ALTER TABLE utilisateur ADD inscription_motif LONGTEXT DEFAULT NULL');
        }

        $hasUniquePseudoIndex = false;
        foreach ($utilisateurTable->getIndexes() as $index) {
            if ($index->isUnique() && $index->getColumns() === ['pseudo']) {
                $hasUniquePseudoIndex = true;
                break;
            }
        }

        if (!$hasUniquePseudoIndex) {
            $this->addSql('CREATE UNIQUE INDEX UNIQ_1D1C63B386CC499D ON utilisateur (pseudo)');
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if ($schemaManager->tablesExist(['signalement'])) {
            $this->addSql('DROP TABLE signalement');
        }

        $utilisateurTable = $schemaManager->introspectTable('utilisateur');

        if ($utilisateurTable->hasIndex('UNIQ_1D1C63B386CC499D')) {
            $this->addSql('DROP INDEX UNIQ_1D1C63B386CC499D ON utilisateur');
        }

        if ($utilisateurTable->hasColumn('inscription_decision_at')) {
            $this->addSql('ALTER TABLE utilisateur DROP inscription_decision_at');
        }

        if ($utilisateurTable->hasColumn('inscription_decision_by')) {
            $this->addSql('ALTER TABLE utilisateur DROP inscription_decision_by');
        }

        if ($utilisateurTable->hasColumn('inscription_motif')) {
            $this->addSql('ALTER TABLE utilisateur DROP inscription_motif');
        }
    }
}
