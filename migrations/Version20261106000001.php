<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261106000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Link external issues to the quote they were exported from';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE external_issues ADD quote_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE external_issues ADD CONSTRAINT fk_ext_issues_quote FOREIGN KEY (quote_id) REFERENCES quotes (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_ext_issues_quote ON external_issues (quote_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE external_issues DROP CONSTRAINT fk_ext_issues_quote');
        $this->addSql('DROP INDEX idx_ext_issues_quote');
        $this->addSql('ALTER TABLE external_issues DROP quote_id');
    }
}
