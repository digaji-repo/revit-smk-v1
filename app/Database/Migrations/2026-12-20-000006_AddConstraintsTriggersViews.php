<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Database\BaseMigration;

/**
 * Aturan yang dijaga langsung oleh database:
 *  - CHECK untuk nilai yang diizinkan (semua database)
 *  - Self reference (reversal, parent RPD)
 *  - Trigger PostgreSQL: transaksi posted tidak berubah, periode tertutup menolak tulisan,
 *    tanggal harus sesuai bulan periode, saldo tidak boleh minus, total rincian = nilai transaksi
 *  - View laporan: buku besar dengan saldo berjalan, rekap biaya per kategori, rekap pajak, pagu manajemen
 */
class AddConstraintsTriggersViews extends BaseMigration
{
    public function up(): void
    {
        $this->checks();
        $this->selfReferences();
        $this->views();

        if ($this->isPg()) {
            $this->triggers();
        } elseif ($this->isMySql()) {
            $this->triggersMySql();
        }
    }

    private function checks(): void
    {
        $c = [
            'school_users'  => ["role IN ('admin','bendahara','ketua_p2sp','kepsek','perencana','pengawas','auditor')"],
            'accounts'      => ["type IN ('BANK','CASH')"],
            'periods'       => ['month BETWEEN 1 AND 12', "status IN ('open','closed')"],
            'payees'        => ["kind IN ('toko','jasa','tenaga_ahli','pekerja','panitia','pegawai','lainnya')"],
            'fund_tranches' => ['percentage > 0 AND percentage <= 100', "status IN ('planned','received')"],
            'tax_types'     => ["kind IN ('withheld','added')"],
            'tax_rules'     => [
                "method IN ('extract_from_inclusive','percent_of_gross','percent_of_dpp','dpp_nilai_lain','tiered','fixed')",
                'valid_to IS NULL OR valid_to >= valid_from',
                'rate >= 0 AND factor > 0 AND min_amount >= 0',
            ],
            'transactions'  => [
                "direction IN ('IN','OUT')",
                'amount > 0',
                "status IN ('draft','posted')",
                "txn_type IN ('tranche_receipt','cash_withdrawal','expense','payroll','honorarium','tax_payment','adjustment','reversal')",
            ],
            'transaction_items' => ['qty > 0', 'unit_price >= 0', 'line_total >= 0'],
            'tax_deposits'  => ["status IN ('draft','deposited')"],
            'workers'       => ["role_code IN ('M','T','P')"],
        ];

        $i = 0;
        foreach ($c as $table => $rules) {
            foreach ($rules as $rule) {
                $i++;
                $this->db->query("ALTER TABLE {$table} ADD CONSTRAINT chk_{$table}_{$i} CHECK ({$rule})");
            }
        }
    }

    private function selfReferences(): void
    {
        $this->db->query('ALTER TABLE transactions ADD CONSTRAINT fk_transactions_reversal FOREIGN KEY (reversal_of_id) REFERENCES transactions (id)');
        $this->db->query('ALTER TABLE rpd_items ADD CONSTRAINT fk_rpd_items_parent FOREIGN KEY (parent_id) REFERENCES rpd_items (id)');
    }

    private function views(): void
    {
        // Buku besar per rekening (dasar Buku Bank, Buku Kas Tunai, BKU) dengan saldo berjalan.
        $this->db->query(<<<'SQL'
CREATE VIEW v_ledger AS
SELECT t.id, t.program_id, t.account_id, a.type AS account_type, t.period_id,
       t.txn_date, t.seq_no, t.doc_no, t.txn_type, t.description, t.direction,
       CASE WHEN t.direction = 'IN'  THEN t.amount END AS masuk,
       CASE WHEN t.direction = 'OUT' THEN t.amount END AS keluar,
       a.opening_balance + SUM(CASE WHEN t.direction = 'IN' THEN t.amount ELSE -t.amount END)
         OVER (PARTITION BY t.account_id ORDER BY t.txn_date, t.seq_no, t.id) AS saldo
FROM transactions t
JOIN accounts a ON a.id = t.account_id
WHERE t.status = 'posted'
SQL);

        // Rekap biaya per bulan dan kategori (upah/bahan/alat/operasional) = matriks laporan keuangan bulanan.
        $this->db->query(<<<'SQL'
CREATE VIEW v_monthly_cost AS
SELECT t.program_id, p.year, p.month, c.code AS category_code, c.name AS category_name,
       SUM(i.line_total) AS total
FROM transaction_items i
JOIN transactions t     ON t.id = i.transaction_id
JOIN periods p          ON p.id = t.period_id
JOIN cost_categories c  ON c.id = i.category_id
WHERE t.status = 'posted' AND t.direction = 'OUT' AND t.txn_type IN ('expense','payroll','honorarium')
GROUP BY t.program_id, p.year, p.month, c.code, c.name
SQL);

        // Rekap pajak per bulan dan jenis, beserta yang sudah/belum disetor.
        $this->db->query(<<<'SQL'
CREATE VIEW v_tax_summary AS
SELECT t.program_id, p.year, p.month, tt.code AS tax_code, tt.name AS tax_name,
       SUM(x.base_amount) AS total_base, SUM(x.tax_amount) AS total_tax,
       SUM(CASE WHEN x.deposit_id IS NULL THEN x.tax_amount ELSE 0 END) AS not_deposited
FROM transaction_taxes x
JOIN transactions t ON t.id = x.transaction_id
JOIN periods p      ON p.id = t.period_id
JOIN tax_types tt   ON tt.id = x.tax_type_id
WHERE t.status = 'posted'
GROUP BY t.program_id, p.year, p.month, tt.code, tt.name
SQL);

        // Pagu biaya manajemen per pos = bobot x total seksi.
        $this->db->query(<<<'SQL'
CREATE VIEW v_management_budget AS
SELECT s.program_id, s.section, l.code, l.description, l.weight,
       s.total_amount, ROUND(l.weight * s.total_amount, 2) AS ceiling_amount
FROM management_budget_lines l
JOIN management_budget_sections s ON s.id = l.section_id
SQL);
    }

    private function triggers(): void
    {
        // 1) Penjaga transaksi: posted tidak berubah/dihapus, periode tertutup menolak, tanggal sesuai periode.
        $this->db->query(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_txn_guard() RETURNS trigger AS $$
DECLARE
  p RECORD;
BEGIN
  IF TG_OP = 'DELETE' THEN
    IF OLD.status = 'posted' THEN
      RAISE EXCEPTION 'Transaksi posted (id=%) tidak boleh dihapus. Buat transaksi pembalik.', OLD.id;
    END IF;
    RETURN OLD;
  END IF;

  IF TG_OP = 'UPDATE' AND OLD.status = 'posted' THEN
    IF (NEW.program_id, NEW.account_id, NEW.period_id, NEW.txn_date, NEW.direction, NEW.txn_type,
        NEW.category_id, NEW.doc_no, NEW.amount, NEW.payee_id, NEW.status, NEW.description)
       IS DISTINCT FROM
       (OLD.program_id, OLD.account_id, OLD.period_id, OLD.txn_date, OLD.direction, OLD.txn_type,
        OLD.category_id, OLD.doc_no, OLD.amount, OLD.payee_id, OLD.status, OLD.description) THEN
      RAISE EXCEPTION 'Transaksi posted (id=%) tidak boleh diubah. Buat transaksi pembalik.', OLD.id;
    END IF;
    RETURN NEW;
  END IF;

  SELECT status, year, month INTO p FROM periods WHERE id = NEW.period_id;
  IF p.status = 'closed' THEN
    RAISE EXCEPTION 'Periode %-% sudah ditutup. Transaksi tidak bisa ditulis.', p.year, p.month;
  END IF;
  IF date_trunc('month', NEW.txn_date) <> make_date(p.year::int, p.month::int, 1)::timestamp THEN
    RAISE EXCEPTION 'Tanggal % tidak sesuai dengan periode %-%.', NEW.txn_date, p.year, p.month;
  END IF;
  RETURN NEW;
END
$$ LANGUAGE plpgsql
SQL);
        $this->db->query('CREATE TRIGGER trg_txn_guard BEFORE INSERT OR UPDATE OR DELETE ON transactions FOR EACH ROW EXECUTE FUNCTION fn_txn_guard()');

        // 2a) Rincian barang tidak berubah bila transaksi sudah posted.
        $this->db->query(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_items_guard() RETURNS trigger AS $$
DECLARE
  tid BIGINT;
  st  TEXT;
BEGIN
  tid := COALESCE(NEW.transaction_id, OLD.transaction_id);
  SELECT status INTO st FROM transactions WHERE id = tid;
  IF st = 'posted' THEN
    RAISE EXCEPTION 'Rincian dari transaksi posted (id=%) tidak boleh diubah.', tid;
  END IF;
  IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
  RETURN NEW;
END
$$ LANGUAGE plpgsql
SQL);
        $this->db->query('CREATE TRIGGER trg_items_guard BEFORE INSERT OR UPDATE OR DELETE ON transaction_items FOR EACH ROW EXECUTE FUNCTION fn_items_guard()');

        // 2b) Pajak transaksi posted tidak berubah, kecuali mengisi deposit_id saat disetor.
        $this->db->query(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_taxes_guard() RETURNS trigger AS $$
DECLARE
  tid BIGINT;
  st  TEXT;
BEGIN
  tid := COALESCE(NEW.transaction_id, OLD.transaction_id);
  SELECT status INTO st FROM transactions WHERE id = tid;
  IF st = 'posted' THEN
    IF TG_OP = 'UPDATE'
       AND (NEW.transaction_id, NEW.tax_type_id, NEW.rule_id, NEW.base_amount, NEW.rate, NEW.tax_amount)
           IS NOT DISTINCT FROM
           (OLD.transaction_id, OLD.tax_type_id, OLD.rule_id, OLD.base_amount, OLD.rate, OLD.tax_amount) THEN
      RETURN NEW; -- boleh: mengisi deposit_id saat pajak disetor
    END IF;
    RAISE EXCEPTION 'Pajak dari transaksi posted (id=%) tidak boleh diubah.', tid;
  END IF;
  IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
  RETURN NEW;
END
$$ LANGUAGE plpgsql
SQL);
        $this->db->query('CREATE TRIGGER trg_taxes_guard BEFORE INSERT OR UPDATE OR DELETE ON transaction_taxes FOR EACH ROW EXECUTE FUNCTION fn_taxes_guard()');

        // 3) Pemeriksaan saat commit: total rincian = nilai transaksi, saldo rekening tidak pernah minus.
        $this->db->query(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_txn_post_check() RETURNS trigger AS $$
DECLARE
  item_sum NUMERIC;
  item_cnt INT;
  ob       NUMERIC;
  minbal   NUMERIC;
BEGIN
  IF NEW.status <> 'posted' THEN RETURN NULL; END IF;

  SELECT COALESCE(SUM(line_total), 0), COUNT(*) INTO item_sum, item_cnt
    FROM transaction_items WHERE transaction_id = NEW.id;
  IF item_cnt > 0 AND item_sum <> NEW.amount THEN
    RAISE EXCEPTION 'Total rincian (%) tidak sama dengan nilai transaksi (%), id=%', item_sum, NEW.amount, NEW.id;
  END IF;

  SELECT opening_balance INTO ob FROM accounts WHERE id = NEW.account_id;
  SELECT MIN(rb) INTO minbal FROM (
    SELECT ob + SUM(CASE WHEN direction = 'IN' THEN amount ELSE -amount END)
             OVER (ORDER BY txn_date, seq_no, id) AS rb
    FROM transactions WHERE account_id = NEW.account_id AND status = 'posted'
  ) s;
  IF minbal < 0 THEN
    RAISE EXCEPTION 'Saldo rekening (id=%) menjadi minus (%) setelah transaksi id=%', NEW.account_id, minbal, NEW.id;
  END IF;
  RETURN NULL;
END
$$ LANGUAGE plpgsql
SQL);
        $this->db->query('CREATE CONSTRAINT TRIGGER trg_txn_post_check AFTER INSERT OR UPDATE ON transactions DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION fn_txn_post_check()');
    }

    private function triggersMySql(): void
    {
        // 1a) BEFORE INSERT ON transactions: periode terbuka & tanggal sesuai bulan periode
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_txn_guard_bi BEFORE INSERT ON transactions FOR EACH ROW
BEGIN
  DECLARE p_status VARCHAR(10);
  DECLARE p_year SMALLINT;
  DECLARE p_month SMALLINT;
  DECLARE msg VARCHAR(128);

  SELECT status, year, month INTO p_status, p_year, p_month FROM periods WHERE id = NEW.period_id;
  IF p_status = 'closed' THEN
    SET msg = CONCAT('Periode ', p_year, '-', p_month, ' sudah ditutup. Transaksi tidak bisa ditulis.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
  IF YEAR(NEW.txn_date) <> p_year OR MONTH(NEW.txn_date) <> p_month THEN
    SET msg = CONCAT('Tanggal ', NEW.txn_date, ' tidak sesuai dengan periode ', p_year, '-', p_month, '.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
END
SQL);

        // 1b) BEFORE UPDATE ON transactions: posted terkunci, periode terbuka, tanggal sesuai
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_txn_guard_bu BEFORE UPDATE ON transactions FOR EACH ROW
BEGIN
  DECLARE p_status VARCHAR(10);
  DECLARE p_year SMALLINT;
  DECLARE p_month SMALLINT;
  DECLARE msg VARCHAR(128);

  IF OLD.status = 'posted' THEN
    IF NOT (
      NEW.program_id <=> OLD.program_id AND
      NEW.account_id <=> OLD.account_id AND
      NEW.period_id <=> OLD.period_id AND
      NEW.txn_date <=> OLD.txn_date AND
      NEW.direction <=> OLD.direction AND
      NEW.txn_type <=> OLD.txn_type AND
      NEW.category_id <=> OLD.category_id AND
      NEW.doc_no <=> OLD.doc_no AND
      NEW.amount <=> OLD.amount AND
      NEW.payee_id <=> OLD.payee_id AND
      NEW.status <=> OLD.status AND
      NEW.description <=> OLD.description
    ) THEN
      SET msg = CONCAT('Transaksi posted (id=', OLD.id, ') tidak boleh diubah. Buat transaksi pembalik.');
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
    END IF;
  ELSE
    SELECT status, year, month INTO p_status, p_year, p_month FROM periods WHERE id = NEW.period_id;
    IF p_status = 'closed' THEN
      SET msg = CONCAT('Periode ', p_year, '-', p_month, ' sudah ditutup. Transaksi tidak bisa ditulis.');
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
    END IF;
    IF YEAR(NEW.txn_date) <> p_year OR MONTH(NEW.txn_date) <> p_month THEN
      SET msg = CONCAT('Tanggal ', NEW.txn_date, ' tidak sesuai dengan periode ', p_year, '-', p_month, '.');
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
    END IF;
  END IF;
END
SQL);

        // 1c) BEFORE DELETE ON transactions: posted tidak boleh dihapus
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_txn_guard_bd BEFORE DELETE ON transactions FOR EACH ROW
BEGIN
  DECLARE msg VARCHAR(128);
  IF OLD.status = 'posted' THEN
    SET msg = CONCAT('Transaksi posted (id=', OLD.id, ') tidak boleh dihapus. Buat transaksi pembalik.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
END
SQL);

        // 2a) transaction_items tidak boleh berubah bila transaksi sudah posted
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_items_guard_bi BEFORE INSERT ON transaction_items FOR EACH ROW
BEGIN
  DECLARE st VARCHAR(10);
  DECLARE msg VARCHAR(128);
  SELECT status INTO st FROM transactions WHERE id = NEW.transaction_id;
  IF st = 'posted' THEN
    SET msg = CONCAT('Rincian dari transaksi posted (id=', NEW.transaction_id, ') tidak boleh diubah.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
END
SQL);
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_items_guard_bu BEFORE UPDATE ON transaction_items FOR EACH ROW
BEGIN
  DECLARE st VARCHAR(10);
  DECLARE msg VARCHAR(128);
  SELECT status INTO st FROM transactions WHERE id = NEW.transaction_id;
  IF st = 'posted' THEN
    SET msg = CONCAT('Rincian dari transaksi posted (id=', NEW.transaction_id, ') tidak boleh diubah.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
END
SQL);
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_items_guard_bd BEFORE DELETE ON transaction_items FOR EACH ROW
BEGIN
  DECLARE st VARCHAR(10);
  DECLARE msg VARCHAR(128);
  SELECT status INTO st FROM transactions WHERE id = OLD.transaction_id;
  IF st = 'posted' THEN
    SET msg = CONCAT('Rincian dari transaksi posted (id=', OLD.transaction_id, ') tidak boleh diubah.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
END
SQL);

        // 2b) transaction_taxes tidak boleh berubah bila posted, kecuali mengisi deposit_id saat setor pajak
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_taxes_guard_bi BEFORE INSERT ON transaction_taxes FOR EACH ROW
BEGIN
  DECLARE st VARCHAR(10);
  DECLARE msg VARCHAR(128);
  SELECT status INTO st FROM transactions WHERE id = NEW.transaction_id;
  IF st = 'posted' THEN
    SET msg = CONCAT('Pajak dari transaksi posted (id=', NEW.transaction_id, ') tidak boleh diubah.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
END
SQL);
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_taxes_guard_bu BEFORE UPDATE ON transaction_taxes FOR EACH ROW
BEGIN
  DECLARE st VARCHAR(10);
  DECLARE msg VARCHAR(128);
  SELECT status INTO st FROM transactions WHERE id = NEW.transaction_id;
  IF st = 'posted' THEN
    IF NOT (
      NEW.transaction_id <=> OLD.transaction_id AND
      NEW.tax_type_id <=> OLD.tax_type_id AND
      NEW.rule_id <=> OLD.rule_id AND
      NEW.base_amount <=> OLD.base_amount AND
      NEW.rate <=> OLD.rate AND
      NEW.tax_amount <=> OLD.tax_amount
    ) THEN
      SET msg = CONCAT('Pajak dari transaksi posted (id=', NEW.transaction_id, ') tidak boleh diubah.');
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
    END IF;
  END IF;
END
SQL);
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_taxes_guard_bd BEFORE DELETE ON transaction_taxes FOR EACH ROW
BEGIN
  DECLARE st VARCHAR(10);
  DECLARE msg VARCHAR(128);
  SELECT status INTO st FROM transactions WHERE id = OLD.transaction_id;
  IF st = 'posted' THEN
    SET msg = CONCAT('Pajak dari transaksi posted (id=', OLD.transaction_id, ') tidak boleh diubah.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
  END IF;
END
SQL);

        // 3a) AFTER UPDATE ON transactions: saat status menjadi posted, cek total rincian & saldo tidak minus
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_txn_post_check_au AFTER UPDATE ON transactions FOR EACH ROW
BEGIN
  DECLARE item_sum DECIMAL(18,2);
  DECLARE item_cnt INT;
  DECLARE ob DECIMAL(18,2);
  DECLARE minbal DECIMAL(18,2);
  DECLARE msg VARCHAR(128);

  IF NEW.status = 'posted' AND OLD.status <> 'posted' THEN
    SELECT COALESCE(SUM(line_total), 0), COUNT(*) INTO item_sum, item_cnt
      FROM transaction_items WHERE transaction_id = NEW.id;
    IF item_cnt > 0 AND item_sum <> NEW.amount THEN
      SET msg = CONCAT('Total rincian (', item_sum, ') tidak sama dengan nilai transaksi (', NEW.amount, '), id=', NEW.id);
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
    END IF;

    SELECT opening_balance INTO ob FROM accounts WHERE id = NEW.account_id;
    SELECT MIN(rb) INTO minbal FROM (
      SELECT ob + SUM(CASE WHEN direction = 'IN' THEN amount ELSE -amount END)
               OVER (ORDER BY txn_date, seq_no, id) AS rb
      FROM transactions WHERE account_id = NEW.account_id AND status = 'posted'
    ) s;
    IF minbal < 0 THEN
      SET msg = CONCAT('Saldo rekening (id=', NEW.account_id, ') menjadi minus (', minbal, ') setelah transaksi id=', NEW.id);
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
    END IF;
  END IF;
END
SQL);

        // 3b) AFTER INSERT ON transactions: bila langsung insert posted, cek saldo tidak minus
        $this->db->query(<<<'SQL'
CREATE TRIGGER trg_txn_post_check_ai AFTER INSERT ON transactions FOR EACH ROW
BEGIN
  DECLARE ob DECIMAL(18,2);
  DECLARE minbal DECIMAL(18,2);
  DECLARE msg VARCHAR(128);

  IF NEW.status = 'posted' THEN
    SELECT opening_balance INTO ob FROM accounts WHERE id = NEW.account_id;
    SELECT MIN(rb) INTO minbal FROM (
      SELECT ob + SUM(CASE WHEN direction = 'IN' THEN amount ELSE -amount END)
               OVER (ORDER BY txn_date, seq_no, id) AS rb
      FROM transactions WHERE account_id = NEW.account_id AND status = 'posted'
    ) s;
    IF minbal < 0 THEN
      SET msg = CONCAT('Saldo rekening (id=', NEW.account_id, ') menjadi minus (', minbal, ') setelah transaksi id=', NEW.id);
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = msg;
    END IF;
  END IF;
END
SQL);
    }

    public function down(): void
    {
        if ($this->isPg()) {
            $this->db->query('DROP TRIGGER IF EXISTS trg_txn_post_check ON transactions');
            $this->db->query('DROP TRIGGER IF EXISTS trg_taxes_guard ON transaction_taxes');
            $this->db->query('DROP TRIGGER IF EXISTS trg_items_guard ON transaction_items');
            $this->db->query('DROP TRIGGER IF EXISTS trg_txn_guard ON transactions');
            $this->db->query('DROP FUNCTION IF EXISTS fn_txn_post_check()');
            $this->db->query('DROP FUNCTION IF EXISTS fn_taxes_guard()');
            $this->db->query('DROP FUNCTION IF EXISTS fn_items_guard()');
            $this->db->query('DROP FUNCTION IF EXISTS fn_txn_guard()');
        } elseif ($this->isMySql()) {
            foreach ([
                'trg_txn_post_check_ai', 'trg_txn_post_check_au',
                'trg_taxes_guard_bd', 'trg_taxes_guard_bu', 'trg_taxes_guard_bi',
                'trg_items_guard_bd', 'trg_items_guard_bu', 'trg_items_guard_bi',
                'trg_txn_guard_bd', 'trg_txn_guard_bu', 'trg_txn_guard_bi',
            ] as $trg) {
                $this->db->query("DROP TRIGGER IF EXISTS {$trg}");
            }
        }

        foreach (['v_management_budget', 'v_tax_summary', 'v_monthly_cost', 'v_ledger'] as $v) {
            $this->db->query("DROP VIEW IF EXISTS {$v}");
        }

        if ($this->isMySql()) {
            $this->db->query('ALTER TABLE rpd_items DROP FOREIGN KEY IF EXISTS fk_rpd_items_parent');
            $this->db->query('ALTER TABLE transactions DROP FOREIGN KEY IF EXISTS fk_transactions_reversal');
        } else {
            $this->db->query('ALTER TABLE rpd_items DROP CONSTRAINT IF EXISTS fk_rpd_items_parent');
            $this->db->query('ALTER TABLE transactions DROP CONSTRAINT IF EXISTS fk_transactions_reversal');
        }
    }
}
