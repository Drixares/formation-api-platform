<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration to remove archived_at column from todo table
 */
final class Version20251123133403 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove archived_at column and index from todo table';
    }

    public function up(Schema $schema): void
    {
        // Drop the index first
        $this->addSql('DROP INDEX IF EXISTS IDX_5A0EB6A0_ARCHIVED_AT');
        // Drop the column
        $this->addSql('ALTER TABLE todo DROP COLUMN archived_at');
    }

    public function down(Schema $schema): void
    {
        // Recreate the column
        $this->addSql('ALTER TABLE todo ADD COLUMN archived_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        // Recreate the index
        $this->addSql('CREATE INDEX IDX_5A0EB6A0_ARCHIVED_AT ON todo (archived_at)');
    }
}

