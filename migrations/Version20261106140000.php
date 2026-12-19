<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261106140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Fix invalid customers.pdf_color_mode default and values';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE customers SET pdf_color_mode = 'light' WHERE pdf_color_mode NOT IN ('light', 'dark')");
        $this->addSql("ALTER TABLE customers ALTER pdf_color_mode SET DEFAULT 'light'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE customers ALTER pdf_color_mode SET DEFAULT 'color'");
    }
}
