<?php

declare(strict_types=1);

namespace App\Commands;

use App\Libraries\TaxCalculator;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * php spark rev:verify
 *
 * Uji penerimaan (acceptance) data seed terhadap angka asli di Excel (golden.json),
 * lalu menguji aturan yang dijaga database. Keluar dengan kode 1 bila ada yang gagal.
 */
class VerifySeed extends BaseCommand
{
    protected $group       = 'Revitalisasi';
    protected $name        = 'rev:verify';
    protected $description = 'Cocokkan data seed dengan Excel (saldo, pajak) dan uji aturan database.';

    private int $pass = 0;
    private int $fail = 0;

    public function run(array $params)
    {
        $db     = db_connect();
        $golden = json_decode((string) file_get_contents(APPPATH . 'Database/SeedData/golden.json'), true, 512, JSON_THROW_ON_ERROR);
        $raw    = json_decode((string) file_get_contents(APPPATH . 'Database/SeedData/transactions_2026.json'), true, 512, JSON_THROW_ON_ERROR);

        $prog = $db->table('programs')->where('name', 'Revitalisasi Sekolah 2026')->get()->getRowArray();
        if (! $prog) {
            CLI::error('Data seed belum ada. Jalankan: php spark db:seed DatabaseSeeder');

            return EXIT_ERROR;
        }
        $pid  = (int) $prog['id'];
        $bank = (int) $db->table('accounts')->where(['program_id' => $pid, 'type' => 'BANK'])->get()->getRow()->id;
        $cash = (int) $db->table('accounts')->where(['program_id' => $pid, 'type' => 'CASH'])->get()->getRow()->id;

        CLI::write('A. Saldo dan jumlah transaksi vs Excel', 'yellow');
        $balanceAt = static fn (int $acc, string $upTo): string => (string) ($db->query(
            'SELECT saldo FROM v_ledger WHERE account_id = ? AND txn_date <= ? ORDER BY txn_date DESC, seq_no DESC, id DESC LIMIT 1',
            [$acc, $upTo]
        )->getRow()->saldo ?? '0');
        $f = $golden['final'];
        $this->eq('Saldo bank akhir Des (BUKU BANK H64)', $balanceAt($bank, '2026-12-31'), (string) $f['bank_balance']);
        $this->eq('Saldo bank akhir Nov = saldo awal Des (BUKU BANK H49)', $balanceAt($bank, '2026-11-30'), '627439200');
        $this->eq('Saldo kas tunai akhir Des (BKT O220)', $balanceAt($cash, '2026-12-31'), (string) $f['cash_balance']);
        $this->eq('Saldo kas tunai akhir Nov (BKT O57)', $balanceAt($cash, '2026-11-30'), '2500');
        $this->eq('Jumlah belanja tunai', (string) $db->query("SELECT COUNT(*) c FROM transactions WHERE program_id = ? AND direction = 'OUT' AND account_id = ? AND status = 'posted'", [$pid, $cash])->getRow()->c, (string) $f['expense_count']);
        $this->eq('Jumlah penarikan tunai (CA.n)', (string) $db->query("SELECT COUNT(*) c FROM transactions WHERE program_id = ? AND txn_type = 'cash_withdrawal' AND direction = 'OUT'", [$pid])->getRow()->c, (string) $f['withdrawal_count']);
        $this->eq('Total belanja tunai', (string) $db->query("SELECT SUM(amount) s FROM transactions WHERE program_id = ? AND direction = 'OUT' AND account_id = ?", [$pid, $cash])->getRow()->s, number_format($f['total_expense'], 2, '.', ''));
        $this->eq('Penerimaan tahap 1', (string) $db->query("SELECT amount FROM transactions WHERE program_id = ? AND txn_type = 'tranche_receipt'", [$pid])->getRow()->amount, number_format($f['tranche_1'], 2, '.', ''));

        CLI::write('B. Rekap biaya per kategori (view v_monthly_cost) vs kolom jenis di BKU', 'yellow');
        $expected = [];
        foreach ($raw['expenses'] as $e) {
            foreach ($e['items'] as $i) {
                $expected[$i['category']] = bcadd($expected[$i['category']] ?? '0', sprintf('%.2F', $i['line_total']), 2);
            }
        }
        $actual = array_column($db->query('SELECT category_code, SUM(total) t FROM v_monthly_cost WHERE program_id = ? GROUP BY category_code', [$pid])->getResultArray(), 't', 'category_code');
        foreach (['a' => 'Upah', 'b' => 'Bahan', 'c' => 'Alat', 'd' => 'Operasional'] as $code => $label) {
            $this->eq("Total {$label} ({$code})", (string) ($actual[$code] ?? '0'), $expected[$code] ?? '0');
        }

        CLI::write('C. Pajak hasil mesin pajak vs PAJAK-NOV / PAJAK-DES (toleransi 0,01)', 'yellow');
        $rows = $db->query(
            'SELECT t.doc_no, tt.code, x.base_amount, x.tax_amount FROM transaction_taxes x
             JOIN transactions t ON t.id = x.transaction_id JOIN tax_types tt ON tt.id = x.tax_type_id WHERE t.program_id = ?',
            [$pid]
        )->getResultArray();
        $got = [];
        foreach ($rows as $r) {
            $got[$r['doc_no']][$r['code']] = $r;
        }
        $map = ['ppn' => 'PPN', 'pph22' => 'PPH22', 'pph4_2' => 'PPH4_2', 'pph21' => 'PPH21', 'pph23' => 'PPH23'];
        foreach ($golden['tax_docs'] as $doc => $g) {
            $want = [];
            foreach ($map as $k => $code) {
                if (isset($g[$k])) {
                    $want[$code] = $g[$k];
                }
            }
            $ok = array_keys($got[$doc] ?? []) === array_keys($want) || (function () use ($got, $doc, $want) {
                $a = array_keys($got[$doc] ?? []);
                $b = array_keys($want);
                sort($a);
                sort($b);

                return $a === $b;
            })();
            foreach ($want as $code => $amt) {
                $have = isset($got[$doc][$code]) ? (float) $got[$doc][$code]['tax_amount'] : null;
                $ok   = $ok && $have !== null && abs($have - (float) $amt) <= 0.01;
                if ($code !== 'PPN' && isset($got[$doc][$code])) {
                    $ok = $ok && abs((float) $got[$doc][$code]['base_amount'] - (float) $g['dpp']) <= 0.01;
                }
            }
            $this->check("Pajak {$doc}: " . implode(' + ', array_keys($want)), $ok, $ok ? '' : 'excel=' . json_encode($want) . ' sistem=' . json_encode(array_map(static fn ($x) => $x['tax_amount'], $got[$doc] ?? [])));
        }
        $extra = array_filter($golden['no_tax_docs'], static fn ($d) => isset($got[$d]));
        $this->check('Tidak ada pajak di ' . count($golden['no_tax_docs']) . ' bukti yang tidak dipotong di Excel', $extra === [], 'ada pajak di: ' . implode(', ', $extra));

        CLI::write('D. Aturan yang dijaga database dan mesin pajak', 'yellow');
        $this->guards($db, $pid, $cash);

        CLI::newLine();
        $total = $this->pass + $this->fail;
        CLI::write("Hasil: {$this->pass}/{$total} lulus", $this->fail === 0 ? 'green' : 'red');

        return $this->fail === 0 ? EXIT_SUCCESS : EXIT_ERROR;
    }

    private function guards($db, int $pid, int $cash): void
    {
        $period = fn (int $m) => (int) $db->table('periods')->where(['program_id' => $pid, 'year' => 2026, 'month' => $m])->get()->getRow()->id;
        $posted = (int) $db->query("SELECT id FROM transactions WHERE account_id = ? AND direction = 'OUT' AND status = 'posted' ORDER BY id LIMIT 1", [$cash])->getRow()->id;
        $q      = fn (string $sql, array $bind = []) => $this->q($db, $sql, $bind);
        $isPg = $db->DBDriver === 'Postgre';
        /** Sisipkan transaksi draft uji, kembalikan id. */
        $draft = function (array $o = []) use ($db, $q, $pid, $cash, $period): int {
            $o += ['account_id' => $cash, 'period_id' => $period(12), 'txn_date' => '2026-12-18', 'doc_no' => 'T' . random_int(1000, 9999), 'amount' => 1000];

            $q(
                "INSERT INTO transactions (program_id, account_id, period_id, txn_date, direction, txn_type, doc_no, description, amount, status, seq_no, created_at, updated_at)
                 VALUES (?, ?, ?, ?, 'OUT', 'expense', ?, 'uji', ?, 'draft', 9999, NOW(), NOW())",
                [$pid, $o['account_id'], $o['period_id'], $o['txn_date'], $o['doc_no'], $o['amount']]
            );

            return (int) $db->insertID();
        };

        $this->expectError('Transaksi posted tidak bisa diubah (nilai)', 'tidak boleh diubah', fn () => $q('UPDATE transactions SET amount = amount + 1 WHERE id = ?', [$posted]));
        $this->expectError('Transaksi posted tidak bisa dihapus', 'tidak boleh dihapus', fn () => $q('DELETE FROM transactions WHERE id = ?', [$posted]));
        $this->expectError('Rincian transaksi posted tidak bisa diubah', 'tidak boleh diubah', fn () => $q('UPDATE transaction_items SET qty = qty + 1 WHERE transaction_id = ?', [$posted]));
        $this->expectError('Pajak transaksi posted tidak bisa diubah', 'tidak boleh diubah', function () use ($q) {
            $id = (int) $q("SELECT transaction_id id FROM transaction_taxes LIMIT 1")->getRow()->id;
            $q('UPDATE transaction_taxes SET tax_amount = tax_amount + 1 WHERE transaction_id = ?', [$id]);
        });
        $this->expectError('Periode tertutup menolak transaksi baru', 'sudah ditutup', function () use ($q, $draft) {
            $q("UPDATE periods SET status = 'closed' WHERE month = 12");
            $draft();
        });
        $this->expectError('Tanggal harus sesuai bulan periode', 'tidak sesuai dengan periode', fn () => $draft(['txn_date' => '2026-11-10']));
        $this->expectError('Nomor bukti ganda ditolak', 'uq_txn_doc_no', function () use ($q, $draft, $posted) {
            $row = $q('SELECT doc_no, period_id, txn_date FROM transactions WHERE id = ?', [$posted])->getRow();
            $draft(['doc_no' => $row->doc_no, 'period_id' => (int) $row->period_id, 'txn_date' => $row->txn_date]);
        });
        $this->expectError('Saldo kas tidak boleh minus', 'menjadi minus', function () use ($q, $draft, $isPg) {
            $id = $draft(['amount' => 999999999, 'doc_no' => 'MINUS1']);
            $q("UPDATE transactions SET status = 'posted' WHERE id = ?", [$id]);
            if ($isPg) {
                $q('SET CONSTRAINTS ALL IMMEDIATE');
            }
        });
        $this->expectError('Total rincian harus sama dengan nilai transaksi', 'Total rincian', function () use ($q, $draft, $isPg) {
            $id = $draft(['amount' => 1000, 'doc_no' => 'SUM1']);
            $q("INSERT INTO transaction_items (transaction_id, line_no, item_name, qty, unit_price, line_total, created_at, updated_at) VALUES (?, 1, 'x', 1, 900, 900, NOW(), NOW())", [$id]);
            $q("UPDATE transactions SET status = 'posted' WHERE id = ?", [$id]);
            if ($isPg) {
                $q('SET CONSTRAINTS ALL IMMEDIATE');
            }
        });
        $this->expectError('Metode pajak tak dikenal ditolak CHECK', 'chk_tax_rules', fn () => $q("UPDATE tax_rules SET method = 'asal' WHERE code = 'PPH22_NPWP'"));
        $this->expectError('Nilai transaksi nol atau negatif ditolak CHECK', 'chk_transactions', function () use ($q, $draft) {
            $draft(['amount' => 0, 'doc_no' => 'NOL1']);
        });

        // Mesin pajak
        $calc = new TaxCalculator($db);
        $this->expectError('Aturan bentrok (prioritas sama) ditolak (BR-15)', 'bentrok', function () use ($q, $calc) {
            $q("INSERT INTO tax_rules (tax_type_id, code, name, conditions, method, rate, factor, price_includes_tax, rounding, min_amount, valid_from, priority, is_active, needs_confirmation)
                SELECT tax_type_id, 'PPH22_DUPLIKAT', name, conditions, method, rate, factor, price_includes_tax, rounding, min_amount, valid_from, priority, is_active, needs_confirmation
                FROM tax_rules WHERE code = 'PPH22_NPWP'");
            $calc->calculate(['txn_date' => '2026-12-01', 'amount' => 5000000, 'category' => 'b', 'payee_kind' => 'toko', 'has_npwp' => true]);
        });
        $before = $calc->calculate(['txn_date' => '2025-12-31', 'amount' => 73444000, 'category' => 'b', 'payee_kind' => 'toko', 'has_npwp' => true]);
        $this->check('Tarif mengikuti tanggal: sebelum 2026-01-01 tidak ada aturan', $before === [], 'ada ' . count($before) . ' baris pajak');
        $non = $calc->calculate(['txn_date' => '2026-12-01', 'amount' => 5000000, 'category' => 'b', 'payee_kind' => 'toko', 'has_npwp' => false]);
        $pph = array_values(array_filter($non, static fn ($l) => $l['tax_code'] === 'PPH22'))[0]['rate'] ?? null;
        $this->check('Tanpa NPWP memakai tarif PPh 22 = 3', $pph !== null && (float) $pph === 3.0, 'tarif=' . var_export($pph, true));
        $small = $calc->calculate(['txn_date' => '2026-12-01', 'amount' => 1851000, 'category' => 'b', 'payee_kind' => 'toko', 'has_npwp' => true]);
        $this->check('Di bawah ambang Rp 2.000.000 tidak dipotong (13/BK/2026 = 1.851.000)', $small === [], 'ada ' . count($small) . ' baris pajak');
        $this->eq('PPh 21 PNS gol IV: 1.000.000 x 15% (HONOR PANITIA G13)', (string) ($calc->calculate(['txn_date' => '2026-12-02', 'amount' => 1000000, 'category' => 'd', 'tax_group' => 'PNS_IV'])[0]['tax_amount'] ?? '-'), '150000.00');
        $this->eq('PPh 21 non-PNS: 700.000 x 50% x 5% (HONOR PANITIA G21)', (string) ($calc->calculate(['txn_date' => '2026-12-02', 'amount' => 700000, 'category' => 'd', 'tax_group' => 'NON_PNS'])[0]['tax_amount'] ?? '-'), '17500.00');
    }

    /** Jalankan query; di CI4 query gagal dalam transaksi manual mengembalikan false, jadi ubah menjadi exception. */
    private function q($db, string $sql, array $bind = [])
    {
        $r = $db->query($sql, $bind);
        if ($r === false) {
            throw new \RuntimeException((string) ($db->error()['message'] ?? 'query gagal'));
        }

        return $r;
    }

    /** Jalankan aksi di dalam transaksi database yang selalu di-rollback; harapkan galat berisi teks tertentu. */
    private function expectError(string $label, string $needle, callable $action): void
    {
        $db = db_connect();
        $msg = null;
        $db->transBegin();

        try {
            $action();
        } catch (Throwable $e) {
            $msg = $e->getMessage();
        }
        $db->transRollback();

        $ok = $msg !== null && stripos($msg, $needle) !== false;
        $this->check($label, $ok, $msg === null ? 'tidak ada galat (seharusnya ditolak)' : 'galat lain: ' . substr($msg, 0, 160));
    }

    private function eq(string $label, string $actual, string $expected): void
    {
        $ok = bccomp(is_numeric($actual) ? $actual : '0', is_numeric($expected) ? $expected : '0', 2) === 0 && is_numeric($actual);
        $this->check($label, $ok, "sistem={$actual} excel={$expected}");
    }

    private function check(string $label, bool $ok, string $detail = ''): void
    {
        $ok ? $this->pass++ : $this->fail++;
        CLI::write(sprintf('  [%s] %s%s', $ok ? 'LULUS' : 'GAGAL', $label, $ok || $detail === '' ? '' : "  -> {$detail}"), $ok ? 'green' : 'red');
    }
}
