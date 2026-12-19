<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130000002 extends AbstractMigration
{
    private const array PARTY_COLUMNS = [
        'name'         => 'VARCHAR(255)',
        'id_type'      => 'VARCHAR(20)',
        'tax_id'       => 'VARCHAR(50)',
        'country_code' => 'VARCHAR(2)',
        'street'       => 'VARCHAR(500)',
        'postal_code'  => 'VARCHAR(20)',
        'city'         => 'VARCHAR(100)',
        'email'        => 'VARCHAR(180)',
    ];

    private const array INVOICE_COLUMNS = [
        'kind'                 => "VARCHAR(20) DEFAULT 'vat' NOT NULL",
        'numbering_series_id'  => 'UUID DEFAULT NULL',
        'sale_date'            => 'DATE DEFAULT NULL',
        'sale_period_start'    => 'DATE DEFAULT NULL',
        'sale_period_end'      => 'DATE DEFAULT NULL',
        'place_of_issue'       => 'VARCHAR(100) DEFAULT NULL',
        'issuer_name'          => 'VARCHAR(150) DEFAULT NULL',
        'price_method'         => "VARCHAR(10) DEFAULT 'net' NOT NULL",
        'default_vat_rate'     => "VARCHAR(10) DEFAULT '23' NOT NULL",
        'exchange_rate'        => 'NUMERIC(12, 6) DEFAULT NULL',
        'exchange_rate_table'  => 'VARCHAR(50) DEFAULT NULL',
        'exchange_rate_date'   => 'DATE DEFAULT NULL',
        'net_total'            => "NUMERIC(14, 2) DEFAULT '0' NOT NULL",
        'vat_total'            => "NUMERIC(14, 2) DEFAULT '0' NOT NULL",
        'gross_total'          => "NUMERIC(14, 2) DEFAULT '0' NOT NULL",
        'vat_total_pln'        => 'NUMERIC(14, 2) DEFAULT NULL',
        'vat_summary'          => "JSON DEFAULT '[]' NOT NULL",
        'payment_method'       => "VARCHAR(20) DEFAULT 'transfer' NOT NULL",
        'bank_name'            => 'VARCHAR(150) DEFAULT NULL',
        'bank_swift'           => 'VARCHAR(20) DEFAULT NULL',
        'paid_amount'          => "NUMERIC(14, 2) DEFAULT '0' NOT NULL",
        'paid_at'              => 'DATE DEFAULT NULL',
        'split_payment'        => 'BOOLEAN DEFAULT false NOT NULL',
        'cash_accounting'      => 'BOOLEAN DEFAULT false NOT NULL',
        'self_billing'         => 'BOOLEAN DEFAULT false NOT NULL',
        'margin_scheme'        => 'VARCHAR(30) DEFAULT NULL',
        'exemption_basis_type' => 'VARCHAR(20) DEFAULT NULL',
        'exemption_basis'      => 'VARCHAR(255) DEFAULT NULL',
        'corrected_invoice_id' => 'UUID DEFAULT NULL',
        'correction_reason'    => 'TEXT DEFAULT NULL',
        'correction_effect'    => 'VARCHAR(30) DEFAULT NULL',
        'advance_amount'       => 'NUMERIC(14, 2) DEFAULT NULL',
        'language'             => "VARCHAR(5) DEFAULT 'pl' NOT NULL",
    ];

    private const string RATE_FROM_PERCENT = "CASE
        WHEN %1\$s = 23 THEN '23' WHEN %1\$s = 22 THEN '22' WHEN %1\$s = 8 THEN '8' WHEN %1\$s = 7 THEN '7'
        WHEN %1\$s = 5 THEN '5' WHEN %1\$s = 4 THEN '4' WHEN %1\$s = 3 THEN '3' WHEN %1\$s = 0 THEN '0'
        ELSE '23' END";

    public function getDescription(): string
    {
        return 'Align invoicing with Polish VAT law: invoice kinds, VAT rate codes, per-rate summaries, party snapshots, numbering series, corrections, advances, currency rates and payments';
    }

    public function up(Schema $schema): void
    {
        $this->abortOnUnsupportedRates();

        $this->createNumberingTables();
        $this->alterInvoices();
        $this->alterInvoiceItems();
        $this->backfillInvoices();
        $this->alterQuotes();

        $this->addSql('ALTER TABLE invoice_pdf_records ADD duplicate_issued_at DATE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invoice_pdf_records DROP duplicate_issued_at');

        $this->addSql('ALTER TABLE quote_items ADD tax_rate NUMERIC(5, 2) DEFAULT \'0\' NOT NULL');
        $this->addSql("UPDATE quote_items SET tax_rate = CASE WHEN vat_rate ~ '^[0-9]+$' THEN vat_rate::numeric ELSE 0 END");
        $this->addSql('ALTER TABLE quote_items DROP vat_rate, DROP discount_percent');
        $this->addSql('ALTER TABLE quote_items ALTER quantity TYPE NUMERIC(10, 2), ALTER unit_price TYPE NUMERIC(10, 2)');
        foreach (['quotes', 'quotes_audit'] as $table) {
            $this->addSql(sprintf("ALTER TABLE %s ALTER default_tax_rate DROP DEFAULT, ALTER default_tax_rate TYPE NUMERIC(5, 2) USING (CASE WHEN default_tax_rate ~ '^[0-9]+$' THEN default_tax_rate::numeric ELSE 23 END), ALTER default_tax_rate SET DEFAULT '23'", $table));
            $this->addSql(sprintf('ALTER TABLE %s DROP price_method', $table));
        }

        $this->addSql('DELETE FROM invoice_items WHERE before_correction = true');
        $this->addSql('ALTER TABLE invoice_items ADD tax_rate NUMERIC(5, 2) DEFAULT \'0\' NOT NULL');
        $this->addSql("UPDATE invoice_items SET tax_rate = CASE WHEN vat_rate ~ '^[0-9]+$' THEN vat_rate::numeric ELSE 0 END");
        $this->addSql('ALTER TABLE invoice_items DROP vat_rate, DROP discount_percent, DROP gtu_code, DROP annex15, DROP before_correction, DROP discount_amount, DROP net_amount, DROP vat_amount, DROP gross_amount');
        $this->addSql('ALTER TABLE invoice_items ALTER quantity TYPE NUMERIC(10, 2), ALTER unit_price TYPE NUMERIC(10, 2)');

        $this->addSql('ALTER TABLE invoices DROP CONSTRAINT FK_6A2F2F9560ED74FE');
        $this->addSql('ALTER TABLE invoices DROP CONSTRAINT FK_6A2F2F95210A46D1');
        $this->addSql('DROP INDEX IDX_6A2F2F9560ED74FE');
        $this->addSql('DROP INDEX IDX_6A2F2F95210A46D1');
        $this->addSql('DROP TABLE invoice_settled_advances_audit');
        $this->addSql('DROP TABLE invoice_settled_advances');

        foreach (['invoices', 'invoices_audit'] as $table) {
            $this->addSql(sprintf("ALTER TABLE %s ADD default_tax_rate NUMERIC(5, 2) DEFAULT '23'", $table));
            $this->addSql(sprintf("UPDATE %s SET default_tax_rate = CASE WHEN default_vat_rate ~ '^[0-9]+$' THEN default_vat_rate::numeric ELSE 23 END", $table));
            $this->addSql(sprintf("UPDATE %s SET number = 'DRAFT-' || substr(id::text, 1, 8) WHERE number IS NULL", $table));
            foreach (array_keys(self::INVOICE_COLUMNS) as $column) {
                $this->addSql(sprintf('ALTER TABLE %s DROP %s', $table, $column));
            }
            foreach (['seller', 'buyer'] as $prefix) {
                foreach (array_keys(self::PARTY_COLUMNS) as $column) {
                    $this->addSql(sprintf('ALTER TABLE %s DROP %s_%s', $table, $prefix, $column));
                }
            }
        }
        $this->addSql('ALTER TABLE invoices ALTER default_tax_rate SET NOT NULL');
        $this->addSql('ALTER TABLE invoices ALTER number SET NOT NULL');

        $this->addSql('DROP TABLE invoice_numbering_counters');
        $this->addSql('DROP TABLE invoice_numbering_series');
    }

    private function abortOnUnsupportedRates(): void
    {
        $supported = '23, 22, 8, 7, 5, 4, 3, 0';
        $sources   = [
            'invoice_items'      => "SELECT COUNT(*) FROM invoice_items WHERE tax_rate NOT IN ($supported)",
            'quote_items'        => "SELECT COUNT(*) FROM quote_items WHERE tax_rate NOT IN ($supported)",
            'recurring_invoices' => "SELECT COUNT(*) FROM recurring_invoices r, json_array_elements(r.items) e WHERE (e->>'taxRate')::numeric NOT IN ($supported)",
        ];

        foreach ($sources as $table => $query) {
            $count = $this->connection->fetchOne($query);
            $this->abortIf($count > 0, sprintf('%s line(s) in "%s" use a tax rate that is not a Polish VAT rate (%s). Correct them before migrating: converting them automatically would change document totals.', $count, $table, $supported));
        }
    }

    private function createNumberingTables(): void
    {
        $this->addSql('CREATE TABLE invoice_numbering_series (id UUID NOT NULL, name VARCHAR(100) NOT NULL, pattern VARCHAR(100) NOT NULL, reset VARCHAR(20) NOT NULL, kind VARCHAR(20) DEFAULT NULL, is_default BOOLEAN DEFAULT false NOT NULL, active BOOLEAN DEFAULT true NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE invoice_numbering_counters (period_key VARCHAR(10) NOT NULL, last_number INT NOT NULL, series_id UUID NOT NULL, PRIMARY KEY (series_id, period_key))');
        $this->addSql('CREATE INDEX IDX_FE820D2D5278319C ON invoice_numbering_counters (series_id)');
        $this->addSql('ALTER TABLE invoice_numbering_counters ADD CONSTRAINT FK_FE820D2D5278319C FOREIGN KEY (series_id) REFERENCES invoice_numbering_series (id) ON DELETE CASCADE NOT DEFERRABLE');

        $this->addSql("INSERT INTO invoice_numbering_series (id, name, pattern, reset, kind, is_default, active, created_at) VALUES
            (gen_random_uuid(), 'Faktury VAT', 'INV/{YYYY}/{nnnn}', 'yearly', NULL, true, true, NOW()),
            (gen_random_uuid(), 'Faktury korygujące', 'KOR/{nnnn}/{YYYY}', 'yearly', 'correction', true, true, NOW()),
            (gen_random_uuid(), 'Faktury proforma', 'PRO/{nnnn}/{YYYY}', 'yearly', 'proforma', true, true, NOW())");

        $this->addSql("INSERT INTO invoice_numbering_counters (series_id, period_key, last_number)
            SELECT s.id, substring(i.number from '^INV/([0-9]{4})/'), MAX(substring(i.number from '^INV/[0-9]{4}/([0-9]+)$')::int)
            FROM invoices i
            CROSS JOIN invoice_numbering_series s
            WHERE s.pattern = 'INV/{YYYY}/{nnnn}' AND i.number ~ '^INV/[0-9]{4}/[0-9]+$' AND i.status <> 'draft'
            GROUP BY s.id, substring(i.number from '^INV/([0-9]{4})/')");
    }

    private function alterInvoices(): void
    {
        foreach (['invoices', 'invoices_audit'] as $table) {
            $audit = $table === 'invoices_audit';
            foreach (self::INVOICE_COLUMNS as $column => $definition) {
                $this->addSql(sprintf('ALTER TABLE %s ADD %s %s', $table, $column, $audit ? $this->nullable($definition) : $definition));
            }
            foreach (['seller', 'buyer'] as $prefix) {
                foreach (self::PARTY_COLUMNS as $column => $type) {
                    $this->addSql(sprintf('ALTER TABLE %s ADD %s_%s %s DEFAULT NULL', $table, $prefix, $column, $type));
                }
            }
            $this->addSql(sprintf('UPDATE %s SET default_vat_rate = %s', $table, sprintf(self::RATE_FROM_PERCENT, 'COALESCE(default_tax_rate, 23)')));
            $this->addSql(sprintf('ALTER TABLE %s DROP default_tax_rate', $table));
        }

        $this->addSql('ALTER TABLE invoices ALTER number DROP NOT NULL');
        $this->addSql('CREATE INDEX IDX_6A2F2F9560ED74FE ON invoices (numbering_series_id)');
        $this->addSql('CREATE INDEX IDX_6A2F2F95210A46D1 ON invoices (corrected_invoice_id)');
        $this->addSql('ALTER TABLE invoices ADD CONSTRAINT FK_6A2F2F9560ED74FE FOREIGN KEY (numbering_series_id) REFERENCES invoice_numbering_series (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('ALTER TABLE invoices ADD CONSTRAINT FK_6A2F2F95210A46D1 FOREIGN KEY (corrected_invoice_id) REFERENCES invoices (id) NOT DEFERRABLE');

        $this->addSql('CREATE TABLE invoice_settled_advances (final_invoice_id UUID NOT NULL, advance_invoice_id UUID NOT NULL, PRIMARY KEY (final_invoice_id, advance_invoice_id))');
        $this->addSql('CREATE INDEX IDX_C94847992A19B528 ON invoice_settled_advances (final_invoice_id)');
        $this->addSql('CREATE INDEX IDX_C94847997D964283 ON invoice_settled_advances (advance_invoice_id)');
        $this->addSql('ALTER TABLE invoice_settled_advances ADD CONSTRAINT FK_C94847992A19B528 FOREIGN KEY (final_invoice_id) REFERENCES invoices (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE invoice_settled_advances ADD CONSTRAINT FK_C94847997D964283 FOREIGN KEY (advance_invoice_id) REFERENCES invoices (id) NOT DEFERRABLE');
        $this->addSql('CREATE TABLE invoice_settled_advances_audit (final_invoice_id UUID NOT NULL, advance_invoice_id UUID NOT NULL, rev INT NOT NULL, revtype VARCHAR(4) NOT NULL, PRIMARY KEY (final_invoice_id, advance_invoice_id, rev))');
        $this->addSql('CREATE INDEX rev_23b1f626274596314185dd136140019c_idx ON invoice_settled_advances_audit (rev)');
    }

    private function alterInvoiceItems(): void
    {
        $this->addSql('ALTER TABLE invoice_items ALTER quantity TYPE NUMERIC(14, 4), ALTER unit_price TYPE NUMERIC(14, 2)');
        $this->addSql("ALTER TABLE invoice_items ADD discount_percent NUMERIC(5, 2) DEFAULT '0' NOT NULL");
        $this->addSql("ALTER TABLE invoice_items ADD vat_rate VARCHAR(10) DEFAULT '23' NOT NULL");
        $this->addSql('ALTER TABLE invoice_items ADD gtu_code VARCHAR(10) DEFAULT NULL');
        $this->addSql('ALTER TABLE invoice_items ADD annex15 BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE invoice_items ADD before_correction BOOLEAN DEFAULT false NOT NULL');
        foreach (['discount_amount', 'net_amount', 'vat_amount', 'gross_amount'] as $column) {
            $this->addSql(sprintf("ALTER TABLE invoice_items ADD %s NUMERIC(14, 2) DEFAULT '0' NOT NULL", $column));
        }
        $this->addSql(sprintf('UPDATE invoice_items SET vat_rate = %s', sprintf(self::RATE_FROM_PERCENT, 'tax_rate')));
        $this->addSql('ALTER TABLE invoice_items DROP tax_rate');
        $this->addSql('UPDATE invoice_items SET net_amount = ROUND(quantity * unit_price, 2)');
        $this->addSql("UPDATE invoice_items SET vat_amount = ROUND(net_amount * vat_rate::numeric / 100, 2) WHERE vat_rate ~ '^[0-9]+$'");
        $this->addSql('UPDATE invoice_items SET gross_amount = net_amount + vat_amount');
    }

    private function backfillInvoices(): void
    {
        $this->addSql("WITH per_rate AS (
                SELECT invoice_id, vat_rate, SUM(net_amount) AS net,
                       ROUND(SUM(net_amount) * (CASE WHEN vat_rate ~ '^[0-9]+$' THEN vat_rate::numeric ELSE 0 END) / 100, 2) AS vat
                FROM invoice_items
                GROUP BY invoice_id, vat_rate
            ), totals AS (
                SELECT invoice_id, SUM(net) AS net, SUM(vat) AS vat,
                       json_agg(json_build_object('rate', vat_rate, 'net', net::text, 'vat', vat::text, 'gross', (net + vat)::text, 'vatPln', NULL)) AS summary
                FROM per_rate
                GROUP BY invoice_id
            )
            UPDATE invoices i SET net_total = t.net, vat_total = t.vat, gross_total = t.net + t.vat, vat_summary = t.summary
            FROM totals t WHERE t.invoice_id = i.id");

        $this->addSql("UPDATE invoices SET number = NULL WHERE status = 'draft'");
        $this->addSql('UPDATE invoices SET sale_date = issued_at');
        $this->addSql("UPDATE invoices SET paid_amount = gross_total, paid_at = updated_at::date WHERE status = 'paid'");
        $this->addSql("UPDATE invoices i SET numbering_series_id = s.id FROM invoice_numbering_series s WHERE s.pattern = 'INV/{YYYY}/{nnnn}' AND i.number LIKE 'INV/%'");

        $normalizedTaxId = "NULLIF(left(regexp_replace(regexp_replace(upper(COALESCE(c.tax_id, '')), '[[:space:].-]', '', 'g'), '^PL([0-9]{10})$', '\\1'), 50), '')";
        $this->addSql(sprintf("UPDATE invoices i SET
                buyer_name = COALESCE(NULLIF(trim(c.company), ''), c.name),
                buyer_tax_id = %1\$s,
                buyer_id_type = CASE
                    WHEN %1\$s IS NULL THEN 'none'
                    WHEN %1\$s ~ '^[0-9]{10}$' THEN 'nip'
                    WHEN %1\$s ~ '^[A-Z]{2}[0-9A-Z+*]{2,12}$' THEN 'eu_vat'
                    ELSE 'foreign' END,
                buyer_country_code = CASE WHEN c.country ~ '^[A-Za-z]{2}$' THEN upper(c.country) ELSE 'PL' END,
                buyer_street = c.address,
                buyer_postal_code = c.postal_code,
                buyer_city = c.city,
                buyer_email = c.email
            FROM customers c WHERE c.id = i.customer_id", $normalizedTaxId));

        $this->addSql("UPDATE invoices SET
                seller_name = (SELECT value FROM system_settings WHERE key = 'COMPANY_NAME'),
                seller_street = (SELECT value FROM system_settings WHERE key = 'COMPANY_ADDRESS'),
                seller_id_type = 'nip',
                seller_country_code = 'PL'
            WHERE status <> 'draft'");
    }

    private function alterQuotes(): void
    {
        foreach (['quotes', 'quotes_audit'] as $table) {
            $this->addSql(sprintf('ALTER TABLE %s ALTER default_tax_rate DROP DEFAULT', $table));
            $this->addSql(sprintf('ALTER TABLE %s ALTER default_tax_rate TYPE VARCHAR(10) USING (%s)', $table, sprintf(self::RATE_FROM_PERCENT, 'default_tax_rate')));
            $this->addSql(sprintf("ALTER TABLE %s ALTER default_tax_rate SET DEFAULT '23'", $table));
            $this->addSql(sprintf("ALTER TABLE %s ADD price_method VARCHAR(10) DEFAULT 'net'%s", $table, $table === 'quotes' ? ' NOT NULL' : ''));
        }

        $this->addSql('ALTER TABLE quote_items ALTER quantity TYPE NUMERIC(14, 4), ALTER unit_price TYPE NUMERIC(14, 2)');
        $this->addSql("ALTER TABLE quote_items ADD discount_percent NUMERIC(5, 2) DEFAULT '0' NOT NULL");
        $this->addSql("ALTER TABLE quote_items ADD vat_rate VARCHAR(10) DEFAULT '23' NOT NULL");
        $this->addSql(sprintf('UPDATE quote_items SET vat_rate = %s', sprintf(self::RATE_FROM_PERCENT, 'tax_rate')));
        $this->addSql('ALTER TABLE quote_items DROP tax_rate');
    }

    private function nullable(string $definition): string
    {
        return trim(str_replace('NOT NULL', '', $definition));
    }
}
