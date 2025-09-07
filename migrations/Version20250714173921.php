<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250714173921 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add enabled columns to product and category tables';
    }

    public function up(Schema $schema): void
    {
        // Add enabled column to product table
        $this->addSql('ALTER TABLE product ADD enabled TINYINT(1) DEFAULT 1 NOT NULL');
        
        // Add enabled column to category table
        $this->addSql('ALTER TABLE category ADD enabled TINYINT(1) DEFAULT 1 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // Remove enabled column from product table
        $this->addSql('ALTER TABLE product DROP enabled');
        
        // Remove enabled column from category table
        $this->addSql('ALTER TABLE category DROP enabled');
    }
}
