<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260225171000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add missing like.is_like column expected by Like entity';
    }

    public function up(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['like'])) {
            return;
        }

        $likeTable = $schemaManager->introspectTable('like');

        if (!$likeTable->hasColumn('is_like')) {
            $this->addSql('ALTER TABLE `like` ADD is_like TINYINT(1) NOT NULL DEFAULT 0');
        }
    }

    public function down(Schema $schema): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['like'])) {
            return;
        }

        $likeTable = $schemaManager->introspectTable('like');

        if ($likeTable->hasColumn('is_like')) {
            $this->addSql('ALTER TABLE `like` DROP is_like');
        }
    }
}

