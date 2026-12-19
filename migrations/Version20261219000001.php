<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219000001 extends AbstractMigration
{
    private const array INVOICE_COLUMNS = [
        'buyer_before_name'           => 'VARCHAR(255) DEFAULT NULL',
        'buyer_before_id_type'        => 'VARCHAR(20) DEFAULT NULL',
        'buyer_before_tax_id'         => 'VARCHAR(50) DEFAULT NULL',
        'buyer_before_country_code'   => 'VARCHAR(2) DEFAULT NULL',
        'buyer_before_street'         => 'VARCHAR(500) DEFAULT NULL',
        'buyer_before_postal_code'    => 'VARCHAR(20) DEFAULT NULL',
        'buyer_before_city'           => 'VARCHAR(100) DEFAULT NULL',
        'buyer_before_email'          => 'VARCHAR(180) DEFAULT NULL',
        'buyer_local_government_unit' => 'BOOLEAN DEFAULT false NOT NULL',
        'buyer_vat_group_member'      => 'BOOLEAN DEFAULT false NOT NULL',
        'third_parties'               => "JSON DEFAULT '[]' NOT NULL",
        'advance_amount_before'       => 'NUMERIC(14, 2) DEFAULT NULL',
    ];

    public function getDescription(): string
    {
        return 'Add third parties, buyer flags, PKWiU/CN codes and buyer/advance corrections to invoices, and VAT rate codes to recurring invoices';
    }

    public function up(Schema $schema): void
    {
        foreach (['invoices', 'invoices_audit'] as $table) {
            foreach (self::INVOICE_COLUMNS as $column => $definition) {
                $this->addSql(sprintf('ALTER TABLE %s ADD %s %s', $table, $column, $table === 'invoices' ? $definition : str_replace(' NOT NULL', '', $definition)));
            }
        }

        $this->addSql('ALTER TABLE invoice_items ADD pkwiu VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE invoice_items ADD cn_code VARCHAR(50) DEFAULT NULL');

        $this->addSql('ALTER TABLE recurring_invoices ALTER default_tax_rate DROP DEFAULT');
        $this->addSql("ALTER TABLE recurring_invoices ALTER default_tax_rate TYPE VARCHAR(10) USING (CASE WHEN default_tax_rate IN (23, 22, 8, 7, 5, 4, 3, 0) THEN trim_scale(default_tax_rate)::text ELSE '23' END)");
        $this->addSql("ALTER TABLE recurring_invoices ALTER default_tax_rate SET DEFAULT '23'");
        $this->addSql('ALTER TABLE recurring_invoices ADD exemption_basis_type VARCHAR(20) DEFAULT NULL');
        $this->addSql('ALTER TABLE recurring_invoices ADD exemption_basis VARCHAR(255) DEFAULT NULL');
        $this->addSql(<<<'SQL'
            UPDATE recurring_invoices r SET items = (
                SELECT json_agg(jsonb_set(e.item, '{taxRate}', to_jsonb(trim_scale((e.item->>'taxRate')::numeric)::text)) ORDER BY e.position)
                FROM jsonb_array_elements(r.items::jsonb) WITH ORDINALITY AS e(item, position)
            )
            WHERE json_array_length(r.items) > 0
        SQL);

        $this->addSql("ALTER TABLE recurring_invoice_runs ADD issue_violations JSON DEFAULT '[]' NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE recurring_invoice_runs DROP issue_violations');

        $this->addSql(<<<'SQL'
            UPDATE recurring_invoices r SET items = (
                SELECT json_agg(jsonb_set(e.item, '{taxRate}', to_jsonb(CASE WHEN e.item->>'taxRate' ~ '^[0-9]+$' THEN e.item->>'taxRate' ELSE '0' END)) ORDER BY e.position)
                FROM jsonb_array_elements(r.items::jsonb) WITH ORDINALITY AS e(item, position)
            )
            WHERE json_array_length(r.items) > 0
        SQL);
        $this->addSql('ALTER TABLE recurring_invoices DROP exemption_basis_type, DROP exemption_basis');
        $this->addSql('ALTER TABLE recurring_invoices ALTER default_tax_rate DROP DEFAULT');
        $this->addSql("ALTER TABLE recurring_invoices ALTER default_tax_rate TYPE NUMERIC(5, 2) USING (CASE WHEN default_tax_rate ~ '^[0-9]+$' THEN default_tax_rate::numeric ELSE 0 END)");
        $this->addSql("ALTER TABLE recurring_invoices ALTER default_tax_rate SET DEFAULT '23'");

        $this->addSql('ALTER TABLE invoice_items DROP pkwiu, DROP cn_code');
        foreach (['invoices', 'invoices_audit'] as $table) {
            foreach (array_keys(self::INVOICE_COLUMNS) as $column) {
                $this->addSql(sprintf('ALTER TABLE %s DROP %s', $table, $column));
            }
        }
    }
}
