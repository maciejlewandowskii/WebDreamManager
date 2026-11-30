<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261129000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add recurring invoice templates and their generation history';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE recurring_invoices (
                id                   UUID           NOT NULL,
                customer_id          UUID           NOT NULL,
                project_id           UUID           DEFAULT NULL,
                name                 VARCHAR(150)   NOT NULL,
                status               VARCHAR(20)    NOT NULL,
                currency             VARCHAR(3)     DEFAULT 'PLN' NOT NULL,
                default_tax_rate     NUMERIC(5, 2)  DEFAULT '23' NOT NULL,
                items                JSON           NOT NULL,
                notes                TEXT           DEFAULT NULL,
                payment_terms        TEXT           DEFAULT NULL,
                bank_account         VARCHAR(200)   DEFAULT NULL,
                payment_due_days     SMALLINT       DEFAULT 14 NOT NULL,
                frequency            VARCHAR(20)    NOT NULL,
                interval_count       SMALLINT       DEFAULT 1 NOT NULL,
                day_of_month         SMALLINT       DEFAULT NULL,
                start_date           DATE           NOT NULL,
                end_date             DATE           DEFAULT NULL,
                max_occurrences      INT            DEFAULT NULL,
                occurrences_count    INT            DEFAULT 0 NOT NULL,
                billing_timing       VARCHAR(20)    NOT NULL,
                issue_mode           VARCHAR(20)    NOT NULL,
                send_email           BOOLEAN        DEFAULT false NOT NULL,
                locale               VARCHAR(5)     DEFAULT 'pl' NOT NULL,
                next_run_date        DATE           DEFAULT NULL,
                last_occurrence_date DATE           DEFAULT NULL,
                last_run_at          TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
                created_at           TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at           TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE INDEX idx_recurring_invoices_due ON recurring_invoices (status, next_run_date)');
        $this->addSql('CREATE INDEX idx_recurring_invoices_customer ON recurring_invoices (customer_id)');
        $this->addSql('CREATE INDEX idx_recurring_invoices_project ON recurring_invoices (project_id)');
        $this->addSql('ALTER TABLE recurring_invoices ADD CONSTRAINT fk_recurring_invoices_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE recurring_invoices ADD CONSTRAINT fk_recurring_invoices_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql(<<<'SQL'
            CREATE TABLE recurring_invoice_runs (
                id                   UUID           NOT NULL,
                recurring_invoice_id UUID           NOT NULL,
                invoice_id           UUID           DEFAULT NULL,
                occurrence_date      DATE           NOT NULL,
                period_start         DATE           NOT NULL,
                period_end           DATE           NOT NULL,
                delivered_at         TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
                delivery_error       VARCHAR(255)   DEFAULT NULL,
                created_at           TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uidx_recurring_invoice_runs_occurrence ON recurring_invoice_runs (recurring_invoice_id, occurrence_date)');
        $this->addSql('CREATE INDEX idx_recurring_invoice_runs_invoice ON recurring_invoice_runs (invoice_id)');
        $this->addSql('ALTER TABLE recurring_invoice_runs ADD CONSTRAINT fk_recurring_invoice_runs_template FOREIGN KEY (recurring_invoice_id) REFERENCES recurring_invoices (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE recurring_invoice_runs ADD CONSTRAINT fk_recurring_invoice_runs_invoice FOREIGN KEY (invoice_id) REFERENCES invoices (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql("INSERT INTO notification_rules (id, event_name, channels, required_permission, is_active, created_at) VALUES (gen_random_uuid(), 'invoice.recurring_generated', '[\"email\", \"sms\"]', NULL, true, NOW())");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM notification_rules WHERE event_name = 'invoice.recurring_generated'");
        $this->addSql('DROP TABLE recurring_invoice_runs');
        $this->addSql('DROP TABLE recurring_invoices');
    }
}
