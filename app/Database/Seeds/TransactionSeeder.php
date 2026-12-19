<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Libraries\TaxCalculator;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Transaksi November-Desember 2026 dari Excel Anda (BUKU BANK, BKT, BKU):
 * 1 penerimaan tahap 1, 9 penarikan tunai (CA.1-CA.9), 60 belanja tunai (1/BK/2026 sampai 60/BK/2026)
 * lengkap dengan rincian barang dan kategori per rincian. Pajak dihitung oleh TaxCalculator
 * dari tabel tax_rules (bukan angka dari Excel). `php spark rev:verify` mencocokkannya dengan Excel.
 *
 * Asumsi (belum ada di Excel, mohon dikoreksi di aplikasi):
 *  - semua toko dianggap ber-NPWP (pola 1,5% di PAJAK-NOV/DES)
 *  - perencana dan pengawas dianggap ber-NPWP
 *  - "Mahanta Rental Teknik" dianggap penyedia jasa (sewa alat)
 */
class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $db   = $this->db;
        $now  = date('Y-m-d H:i:s');
        $file = APPPATH . 'Database/SeedData/transactions_2026.json';
        $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

        $prog = $db->table('programs')->where('name', 'Revitalisasi Sekolah 2026')->get()->getRowArray();
        if (! $prog) {
            throw new RuntimeException('Jalankan SchoolProgramSeeder lebih dulu.');
        }
        $pid = (int) $prog['id'];
        if ($db->table('transactions')->where('program_id', $pid)->countAllResults() > 0) {
            CLI::write('Transaksi sudah ada, TransactionSeeder dilewati.', 'yellow');

            return;
        }

        $schoolId = (int) $prog['school_id'];
        $bank = (int) $db->table('accounts')->where(['program_id' => $pid, 'type' => 'BANK'])->get()->getRow()->id;
        $cash = (int) $db->table('accounts')->where(['program_id' => $pid, 'type' => 'CASH'])->get()->getRow()->id;
        $user = (int) $db->table('users')->where('email', 'bendahara@contoh.test')->get()->getRow()->id;
        $cats = array_column($db->table('cost_categories')->get()->getResultArray(), 'id', 'code');

        $periods = [];
        foreach ($db->table('periods')->where('program_id', $pid)->get()->getResultArray() as $p) {
            $periods[sprintf('%04d-%02d', $p['year'], $p['month'])] = (int) $p['id'];
        }
        $period = static fn (string $date): int => $periods[substr($date, 0, 7)] ?? throw new RuntimeException("Periode untuk {$date} belum ada.");

        $calc = new TaxCalculator($db);
        $db->transStart();

        // --- Penerima (toko, perencana, pengawas) ---
        $officials = [];
        foreach ($db->table('program_officials')->where('program_id', $pid)->get()->getResultArray() as $o) {
            $officials[$o['role']] = $o['name'];
        }
        $payeeId = [];
        $ensurePayee = function (string $name, string $kind) use ($db, $schoolId, $now, &$payeeId): int {
            $key = mb_strtolower($name);
            if (isset($payeeId[$key])) {
                return $payeeId[$key];
            }
            $db->table('payees')->insert(['school_id' => $schoolId, 'name' => $name, 'kind' => $kind, 'created_at' => $now, 'updated_at' => $now]);
            $id = (int) $db->insertID();
            $db->table('payee_tax_profiles')->insert(['payee_id' => $id, 'has_npwp' => 1, 'created_at' => $now, 'updated_at' => $now]);

            return $payeeId[$key] = $id;
        };

        $seq = [$bank => 0, $cash => 0];
        $insertTxn = function (array $t) use ($db, $pid, $user, $now, &$seq, $period): int {
            $seq[$t['account_id']]++;
            $db->table('transactions')->insert($t + [
                'program_id' => $pid, 'period_id' => $period($t['txn_date']), 'seq_no' => $seq[$t['account_id']],
                'status' => 'draft', 'created_by' => $user, 'created_at' => $now, 'updated_at' => $now,
            ]);

            return (int) $db->insertID();
        };
        $post = fn (int $id) => $db->table('transactions')->where('id', $id)->update(['status' => 'posted', 'approved_by' => $user, 'posted_at' => $now, 'updated_at' => $now]);

        // --- 1) Penerimaan tahap 1 (BUKU BANK baris 12) ---
        $tranche = $db->table('fund_tranches')->where(['program_id' => $pid, 'tranche_no' => 1])->get()->getRowArray();
        $id = $insertTxn([
            'account_id' => $bank, 'txn_date' => $tranche['received_date'], 'direction' => 'IN', 'txn_type' => 'tranche_receipt',
            'doc_no' => '1', 'description' => 'Terima dari Direktorat PSMP Jakarta (Tahap 1)', 'amount' => $tranche['received_amount'],
        ]);
        $post($id);

        // --- 2) Gabungkan penarikan tunai dan belanja sesuai urutan baris di BKT Excel ---
        $events = [];
        foreach ($data['cash_in'] as $c) {
            $events[] = ['kind' => 'withdrawal', 'row_no' => $c['row'], 'row' => $c];
        }
        foreach ($data['expenses'] as $e) {
            $events[] = ['kind' => 'expense', 'row_no' => $e['row'], 'row' => $e];
        }
        usort($events, static fn ($a, $b) => $a['row_no'] <=> $b['row_no']);

        $counts = ['withdrawal' => 0, 'expense' => 0, 'taxes' => 0];
        foreach ($events as $ev) {
            $r = $ev['row'];

            if ($ev['kind'] === 'withdrawal') {
                $group = sprintf('%08x-0000-4000-8000-%012x', random_int(0, 0xFFFFFFFF), random_int(0, 0xFFFFFFFFFFFF));
                $common = ['txn_date' => $r['date'], 'txn_type' => 'cash_withdrawal', 'doc_no' => $r['doc_no'], 'description' => $r['description'], 'amount' => $r['amount'], 'transfer_group_id' => $group];
                $out = $insertTxn($common + ['account_id' => $bank, 'direction' => 'OUT']);
                $post($out);
                $in = $insertTxn($common + ['account_id' => $cash, 'direction' => 'IN']);
                $post($in);
                $counts['withdrawal']++;

                continue;
            }

            // Belanja tunai
            $desc    = $r['description'];
            $payee   = null;
            $kind    = 'toko';
            $isUpah  = (bool) preg_match('/\bUpah\b/i', $desc);
            if (stripos($desc, 'Perencanaan') !== false) {
                $payee = $ensurePayee($officials['perencana'], 'tenaga_ahli');
                $kind  = 'tenaga_ahli';
            } elseif (stripos($desc, 'Pengawasan') !== false) {
                $payee = $ensurePayee($officials['pengawas'], 'tenaga_ahli');
                $kind  = 'tenaga_ahli';
            } elseif (preg_match('/\bdari\s+(?:toko\s+)?(.+)$/i', $desc, $m) && stripos(trim($m[1]), 'bank') !== 0) {
                $vendor = trim($m[1]);
                $kind   = stripos($vendor, 'Rental') !== false ? 'jasa' : 'toko';
                $payee  = $ensurePayee($vendor, $kind);
            }

            $itemCats = array_unique(array_column($r['items'], 'category'));
            $txnId = $insertTxn([
                'account_id' => $cash, 'txn_date' => $r['date'], 'direction' => 'OUT', 'txn_type' => $isUpah ? 'payroll' : 'expense',
                'category_id' => count($itemCats) === 1 ? $cats[$itemCats[0]] : null,
                'doc_no' => $r['doc_no'], 'description' => $desc, 'amount' => $r['amount'], 'payee_id' => $payee,
            ]);

            foreach ($r['items'] as $n => $it) {
                $db->table('transaction_items')->insert([
                    'transaction_id' => $txnId, 'line_no' => $n + 1, 'category_id' => $cats[$it['category']],
                    'item_name' => $it['name'], 'qty' => $it['qty'], 'unit' => $it['unit'], 'unit_price' => $it['unit_price'],
                    'line_total' => $it['line_total'], 'is_asset' => (int) (bool) preg_match('/^(Meja|Kursi|Lemari)/i', $it['name']),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            // Pajak otomatis dari aturan
            if (count($itemCats) === 1) {
                $lines = $calc->calculate([
                    'txn_date' => $r['date'], 'amount' => $r['amount'], 'category' => $itemCats[0],
                    'payee_kind' => $payee ? $kind : null, 'has_npwp' => true, 'tax_group' => null,
                ]);
                foreach ($lines as $l) {
                    $db->table('transaction_taxes')->insert([
                        'transaction_id' => $txnId, 'tax_type_id' => $l['tax_type_id'], 'rule_id' => $l['rule_id'],
                        'rule_snapshot' => json_encode($l['rule_snapshot'], JSON_UNESCAPED_UNICODE),
                        'base_amount' => $l['base_amount'], 'rate' => $l['rate'], 'tax_amount' => $l['tax_amount'],
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $counts['taxes']++;
                }
            }

            $post($txnId);
            $counts['expense']++;
        }

        // --- Penghitung nomor bukti ---
        foreach ([['BK', $counts['expense']], ['CA', $counts['withdrawal']]] as [$type, $last]) {
            $db->table('document_sequences')->insert(['program_id' => $pid, 'doc_type' => $type, 'year' => 2026, 'last_no' => $last, 'created_at' => $now, 'updated_at' => $now]);
        }

        $db->transComplete(); // trigger saldo dan total rincian diperiksa di sini (deferred)

        CLI::write(sprintf('Transaksi: 1 penerimaan, %d penarikan tunai, %d belanja, %d baris pajak.', $counts['withdrawal'], $counts['expense'], $counts['taxes']), 'green');
    }
}
