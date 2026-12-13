<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261213190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Version de session : révocation des jetons et fermeture des sessions';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf($schema->getTable('users')->hasColumn('version_session'), 'Colonne déjà présente.');
        $this->addSql('ALTER TABLE users ADD version_session INTEGER DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users DROP COLUMN version_session');
    }
}
