<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260219162000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add missing profil.date_naissance column used by Profil::dateNaissance';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $profilTable = $schemaManager->introspectTable('profil');

        if (!$profilTable->hasColumn('date_naissance')) {
            $this->addSql('ALTER TABLE profil ADD date_naissance DATE DEFAULT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        $profilTable = $schemaManager->introspectTable('profil');

        if ($profilTable->hasColumn('date_naissance')) {
            $this->addSql('ALTER TABLE profil DROP date_naissance');
        }
    }
}
