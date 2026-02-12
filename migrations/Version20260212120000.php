<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260212120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make profil.id_profil the auto-increment primary key';
    }

    public function up(Schema $schema): void
    {

        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY FK_14B78418275ED078');
        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY FK_14B78418A76B6C5F');
        $this->addSql('ALTER TABLE profil_centre_interet DROP FOREIGN KEY FK_CB1BDDC9275ED078');
        $this->addSql('UPDATE profil SET id_profil = id');

        $this->addSql('ALTER TABLE profil DROP PRIMARY KEY, DROP COLUMN id, ADD PRIMARY KEY (id_profil)');
        $this->addSql('ALTER TABLE profil MODIFY id_profil INT NOT NULL AUTO_INCREMENT');

        $this->addSql('ALTER TABLE photo ADD CONSTRAINT FK_14B78418275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id_profil)');
        $this->addSql('ALTER TABLE photo ADD CONSTRAINT FK_14B78418A76B6C5F FOREIGN KEY (id_profil_id) REFERENCES profil (id_profil)');
        $this->addSql('ALTER TABLE profil_centre_interet ADD CONSTRAINT FK_CB1BDDC9275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id_profil) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {

        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY FK_14B78418275ED078');
        $this->addSql('ALTER TABLE photo DROP FOREIGN KEY FK_14B78418A76B6C5F');
        $this->addSql('ALTER TABLE profil_centre_interet DROP FOREIGN KEY FK_CB1BDDC9275ED078');

        $this->addSql('ALTER TABLE profil ADD id INT DEFAULT NULL FIRST');
        $this->addSql('UPDATE profil SET id = id_profil');
        $this->addSql('ALTER TABLE profil DROP PRIMARY KEY, ADD PRIMARY KEY (id)');
        $this->addSql('ALTER TABLE profil MODIFY id INT NOT NULL AUTO_INCREMENT');
        $this->addSql('ALTER TABLE profil MODIFY id_profil INT NOT NULL');

        $this->addSql('ALTER TABLE photo ADD CONSTRAINT FK_14B78418275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id)');
        $this->addSql('ALTER TABLE photo ADD CONSTRAINT FK_14B78418A76B6C5F FOREIGN KEY (id_profil_id) REFERENCES profil (id)');
        $this->addSql('ALTER TABLE profil_centre_interet ADD CONSTRAINT FK_CB1BDDC9275ED078 FOREIGN KEY (profil_id) REFERENCES profil (id) ON DELETE CASCADE');
    }
}
