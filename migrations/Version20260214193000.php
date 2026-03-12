<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260214193000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout champs validation inscriptions (qui/quoi/quand + motif)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur ADD inscription_decision_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE utilisateur ADD inscription_decision_by VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE utilisateur ADD inscription_motif LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE utilisateur DROP inscription_decision_at');
        $this->addSql('ALTER TABLE utilisateur DROP inscription_decision_by');
        $this->addSql('ALTER TABLE utilisateur DROP inscription_motif');
    }
}
