<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251123132821 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // Change due_date column from TIMESTAMP to DATE to allow date-only values
        $this->addSql('ALTER TABLE todo ALTER due_date TYPE DATE USING due_date::date');
    }

    public function down(Schema $schema): void
    {
        // Revert due_date column from DATE back to TIMESTAMP
        $this->addSql('ALTER TABLE todo ALTER due_date TYPE TIMESTAMP(0) WITHOUT TIME ZONE USING due_date::timestamp');
    }
}
