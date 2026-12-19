<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\TaxCalculator;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Layanan inti pencatatan dan posting transaksi keuangan (Single Source of Truth).
 * Menegakkan BR-01 s.d. BR-15 secara atomik bersama kunci baris & trigger MariaDB.
 */
final class PostTransactionService
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    private function db(): BaseConnection
    {
        return $this->db ?? db_connect();
    }

    /** Ambil periode terbuka sesuai tanggal transaksi. */
    public function resolveOpenPeriod(int $programId, string $txnDate): array
    {
        $ts = strtotime($txnDate);
        if ($ts === false) {
            throw new RuntimeException('Format tanggal transaksi tidak valid.');
        }
        $year  = (int) date('Y', $ts);
        $month = (int) date('n', $ts);

        $period = $this->db()->table('periods')
            ->where(['program_id' => $programId, 'year' => $year, 'month' => $month])
            ->get()->getRowArray();

        if (! $period) {
            throw new RuntimeException('Periode ' . nama_bulan($month) . " {$year} belum dibuka. Buka periode di menu Periode & Kunci Bulan terlebih dahulu.");
        }
        if ($period['status'] !== 'open') {
            throw new RuntimeException('Periode ' . nama_bulan($month) . " {$year} sudah ditutup. Transaksi tidak dapat ditambahkan.");
        }

        return $period;
    }

    /** Ambil saldo berjalan terakhir rekening (dengan kunci baris FOR UPDATE saat di dalam transaksi). */
    public function lockAccountAndGetBalance(int $accountId): array
    {
        $acc = $this->db()->query('SELECT * FROM accounts WHERE id = ? FOR UPDATE', [$accountId])->getRowArray();
        if (! $acc) {
            throw new RuntimeException('Rekening tidak ditemukan.');
        }

        $row = $this->db()->query(
            "SELECT COALESCE(SUM(CASE WHEN direction = 'IN' THEN amount ELSE -amount END), 0) AS net,
                    COALESCE(MAX(seq_no), 0) AS max_seq
             FROM transactions WHERE account_id = ? AND status = 'posted'",
            [$accountId]
        )->getRowArray();

        $balance = bcadd((string) $acc['opening_balance'], (string) ($row['net'] ?? '0'), 2);

        return [
            'account' => $acc,
            'balance' => $balance,
            'nextSeq' => ((int) ($row['max_seq'] ?? 0)) + 1,
        ];
    }

    /** Terbitkan nomor bukti unik berurutan dengan kunci baris (BR-01). */
    public function nextDocNo(int $programId, string $docType, int $year): string
    {
        $db  = $this->db();
        $now = date('Y-m-d H:i:s');
        $row = $db->query(
            'SELECT * FROM document_sequences WHERE program_id = ? AND doc_type = ? AND year = ? FOR UPDATE',
            [$programId, $docType, $year]
        )->getRowArray();

        if (! $row) {
            $next = 1;
            $db->table('document_sequences')->insert([
                'program_id' => $programId,
                'doc_type'   => $docType,
                'year'       => $year,
                'last_no'    => $next,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $next = ((int) $row['last_no']) + 1;
            $db->table('document_sequences')->where('id', (int) $row['id'])->update([
                'last_no'    => $next,
                'updated_at' => $now,
            ]);
        }

        if ($docType === 'CA') {
            return 'CA.' . $next;
        }
        if ($docType === 'REV') {
            return "REV-{$next}/{$year}";
        }
        if ($docType === 'TR') {
            return (string) $next;
        }

        $prog = $db->table('programs')->select('doc_no_format')->where('id', $programId)->get()->getRowArray();
        $fmt  = (string) ($prog['doc_no_format'] ?? '{seq}/BK/{year}');

        return strtr($fmt, [
            '{seq}'  => (string) $next,
            '{seq3}' => str_pad((string) $next, 3, '0', STR_PAD_LEFT),
            '{year}' => (string) $year,
        ]);
    }

    /** Catat dana masuk tahap 1/2 dari Direktorat PSMP di Buku Bank (BR-07). */
    public function recordTrancheReceipt(int $programId, int $trancheNo, string $txnDate, string $amount, string $description, int $userId): int
    {
        $db     = $this->db();
        $amount = parse_money($amount);
        if (bccomp($amount, '0', 2) <= 0) {
            throw new RuntimeException('Nominal dana masuk harus lebih besar dari nol.');
        }

        $db->transException(true)->transStart();

        $period = $this->resolveOpenPeriod($programId, $txnDate);
        $tranche = $db->table('fund_tranches')->where(['program_id' => $programId, 'tranche_no' => $trancheNo])->get()->getRowArray();
        if (! $tranche) {
            throw new RuntimeException("Tahap pencairan {$trancheNo} tidak ditemukan.");
        }
        if ($tranche['status'] === 'received') {
            throw new RuntimeException("Dana Tahap {$trancheNo} sudah pernah dicatat cair.");
        }
        if ($trancheNo > 1) {
            $prev = $db->table('fund_tranches')->where(['program_id' => $programId, 'tranche_no' => $trancheNo - 1])->get()->getRowArray();
            if (! $prev || $prev['status'] !== 'received') {
                throw new RuntimeException('Tahap ' . $trancheNo . ' hanya dapat dicatat setelah Tahap ' . ($trancheNo - 1) . ' tercatat cair (BR-07).');
            }
        }

        $bankRow = $db->table('accounts')->where(['program_id' => $programId, 'type' => 'BANK'])->get()->getRowArray();
        if (! $bankRow) {
            throw new RuntimeException('Rekening Bank tidak ditemukan.');
        }
        $lock = $this->lockAccountAndGetBalance((int) $bankRow['id']);
        $now  = date('Y-m-d H:i:s');
        $docNo = (string) $trancheNo;

        $db->table('transactions')->insert([
            'program_id'  => $programId,
            'account_id'  => (int) $bankRow['id'],
            'period_id'   => (int) $period['id'],
            'txn_date'    => $txnDate,
            'direction'   => 'IN',
            'txn_type'    => 'tranche_receipt',
            'doc_no'      => $docNo,
            'seq_no'      => $lock['nextSeq'],
            'description' => $description ?: "Terima Dana Revitalisasi (Tahap {$trancheNo})",
            'amount'      => $amount,
            'status'      => 'draft',
            'created_by'  => $userId,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $txnId = (int) $db->insertID();

        $db->table('transactions')->where('id', $txnId)->update([
            'status'      => 'posted',
            'approved_by' => $userId,
            'posted_at'   => $now,
            'updated_at'  => $now,
        ]);

        $db->table('fund_tranches')->where('id', (int) $tranche['id'])->update([
            'received_amount' => $amount,
            'received_date'   => $txnDate,
            'status'          => 'received',
            'updated_at'      => $now,
        ]);

        (new AuditService($db))->log('transactions', $txnId, 'tranche_receipt', null, [
            'tranche_no' => $trancheNo, 'amount' => $amount, 'txn_date' => $txnDate,
        ], $userId);

        $db->transComplete();

        return $txnId;
    }

    /** Penarikan tunai atomik: BANK OUT + CASH IN dengan kode CA.n dan transfer_group_id yang sama (BR-02, BR-03). */
    public function recordCashWithdrawal(int $programId, string $txnDate, string $amount, string $description, int $userId): array
    {
        $db     = $this->db();
        $amount = parse_money($amount);
        if (bccomp($amount, '0', 2) <= 0) {
            throw new RuntimeException('Nominal penarikan tunai harus lebih besar dari nol.');
        }

        $db->transException(true)->transStart();

        $period  = $this->resolveOpenPeriod($programId, $txnDate);
        $bankRow = $db->table('accounts')->where(['program_id' => $programId, 'type' => 'BANK'])->get()->getRowArray();
        $cashRow = $db->table('accounts')->where(['program_id' => $programId, 'type' => 'CASH'])->get()->getRowArray();
        if (! $bankRow || ! $cashRow) {
            throw new RuntimeException('Rekening Bank atau Kas Tunai belum tersedia.');
        }

        $bankLock = $this->lockAccountAndGetBalance((int) $bankRow['id']);
        $cashLock = $this->lockAccountAndGetBalance((int) $cashRow['id']);

        if (bccomp($bankLock['balance'], $amount, 2) < 0) {
            throw new RuntimeException('Saldo bank tidak cukup (tersedia ' . rupiah($bankLock['balance']) . ').');
        }

        $year  = (int) substr($txnDate, 0, 4);
        $docNo = $this->nextDocNo($programId, 'CA', $year);
        $group = sprintf('%08x-0000-4000-8000-%012x', random_int(0, 0xFFFFFFFF), random_int(0, 0xFFFFFFFFFFFF));
        $now   = date('Y-m-d H:i:s');
        $desc  = $description !== '' ? $description : "Pengambilan tunai dari bank ({$docNo})";

        $common = [
            'program_id'        => $programId,
            'period_id'         => (int) $period['id'],
            'txn_date'          => $txnDate,
            'txn_type'          => 'cash_withdrawal',
            'doc_no'            => $docNo,
            'description'       => $desc,
            'amount'            => $amount,
            'transfer_group_id' => $group,
            'status'            => 'draft',
            'created_by'        => $userId,
            'created_at'        => $now,
            'updated_at'        => $now,
        ];

        $db->table('transactions')->insert($common + ['account_id' => (int) $bankRow['id'], 'direction' => 'OUT', 'seq_no' => $bankLock['nextSeq']]);
        $bankTxnId = (int) $db->insertID();
        $db->table('transactions')->where('id', $bankTxnId)->update(['status' => 'posted', 'approved_by' => $userId, 'posted_at' => $now, 'updated_at' => $now]);

        $db->table('transactions')->insert($common + ['account_id' => (int) $cashRow['id'], 'direction' => 'IN', 'seq_no' => $cashLock['nextSeq']]);
        $cashTxnId = (int) $db->insertID();
        $db->table('transactions')->where('id', $cashTxnId)->update(['status' => 'posted', 'approved_by' => $userId, 'posted_at' => $now, 'updated_at' => $now]);

        (new AuditService($db))->log('transactions', $bankTxnId, 'cash_withdrawal', null, [
            'doc_no' => $docNo, 'amount' => $amount, 'bank_txn_id' => $bankTxnId, 'cash_txn_id' => $cashTxnId,
        ], $userId);

        $db->transComplete();

        return ['bank_txn_id' => $bankTxnId, 'cash_txn_id' => $cashTxnId, 'doc_no' => $docNo];
    }

    /**
     * Catat belanja tunai (BKT) lengkap dengan rincian barang, hitung pajak otomatis (atau override beralasan),
     * dan otomatis membentuk aset inventaris bila rincian ditandai is_asset = 1 (BR-01, BR-03, BR-04, BR-05, BR-12, BR-14).
     *
     * @param list<array{item_name:string,qty:string,unit?:string,unit_price:string,category_id:int,is_asset?:int,rpd_item_id?:int|null}> $items
     * @param array<string,array{tax_amount:string,reason:string}>|null $taxOverrides keyed by tax_code
     */
    public function recordExpense(
        int $programId,
        array $payload,
        array $items,
        int $userId,
        bool $postImmediately = true,
        ?array $taxOverrides = null
    ): int {
        $db = $this->db();
        if ($items === []) {
            throw new RuntimeException('Belanja tunai wajib memiliki minimal satu baris rincian barang (BR-04).');
        }

        $txnDate = (string) ($payload['txn_date'] ?? '');
        $txnType = (string) ($payload['txn_type'] ?? 'expense');
        $desc    = trim((string) ($payload['description'] ?? ''));
        $payeeId = ! empty($payload['payee_id']) ? (int) $payload['payee_id'] : null;
        $notes   = trim((string) ($payload['notes'] ?? '')) ?: null;

        if ($desc === '') {
            throw new RuntimeException('Uraian transaksi wajib diisi.');
        }

        // Hitung total rincian dengan BCMath
        $normalizedItems = [];
        $totalAmount     = '0.00';
        $catIds          = [];
        foreach ($items as $idx => $it) {
            $name = trim((string) ($it['item_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $qtyRaw    = str_replace(',', '.', trim((string) ($it['qty'] ?? '1')));
            $qty       = is_numeric($qtyRaw) ? bcadd($qtyRaw, '0', 3) : '1.000';
            $unitPrice = parse_money((string) ($it['unit_price'] ?? '0'));
            if (bccomp($qty, '0', 3) <= 0 || bccomp($unitPrice, '0', 2) < 0) {
                throw new RuntimeException('Jumlah barang harus > 0 dan harga satuan tidak boleh negatif.');
            }
            // line_total = ROUND(qty * unit_price, 2) half-up
            $rawLine   = bcmul($qty, $unitPrice, 6);
            $lineTotal = bcadd(bcadd($rawLine, '0.005', 6), '0', 2);
            $catId     = (int) ($it['category_id'] ?? 0);
            if ($catId <= 0) {
                throw new RuntimeException('Setiap rincian barang wajib memilih jenis biaya (a/b/c/d).');
            }
            $catIds[] = $catId;
            $totalAmount = bcadd($totalAmount, $lineTotal, 2);
            $normalizedItems[] = [
                'line_no'     => count($normalizedItems) + 1,
                'category_id' => $catId,
                'item_name'   => $name,
                'qty'         => $qty,
                'unit'        => trim((string) ($it['unit'] ?? '')) ?: null,
                'unit_price'  => $unitPrice,
                'line_total'  => $lineTotal,
                'is_asset'    => ! empty($it['is_asset']) ? 1 : 0,
                'rpd_item_id' => ! empty($it['rpd_item_id']) ? (int) $it['rpd_item_id'] : null,
            ];
        }

        if ($normalizedItems === [] || bccomp($totalAmount, '0', 2) <= 0) {
            throw new RuntimeException('Total rincian barang harus lebih besar dari nol.');
        }

        $db->transException(true)->transStart();

        $period  = $this->resolveOpenPeriod($programId, $txnDate);
        $cashRow = $db->table('accounts')->where(['program_id' => $programId, 'type' => 'CASH'])->get()->getRowArray();
        if (! $cashRow) {
            throw new RuntimeException('Rekening Kas Tunai tidak ditemukan.');
        }
        $cashLock = $this->lockAccountAndGetBalance((int) $cashRow['id']);

        if ($postImmediately && bccomp($cashLock['balance'], $totalAmount, 2) < 0) {
            throw new RuntimeException('Saldo kas tidak cukup (tersedia ' . rupiah($cashLock['balance']) . '). Tarik tunai dari bank terlebih dahulu.');
        }

        // BR-07: Total pengeluaran program tidak boleh melebihi dana yang sudah cair
        $receivedSum = (string) ($db->query('SELECT COALESCE(SUM(received_amount), 0) AS s FROM fund_tranches WHERE program_id = ?', [$programId])->getRow()->s ?? '0');
        $spentSum    = (string) ($db->query(
            "SELECT COALESCE(SUM(CASE
                WHEN direction = 'OUT' AND txn_type IN ('expense','payroll','honorarium') THEN amount
                WHEN direction = 'IN' AND txn_type = 'reversal' AND reversal_of_id IS NOT NULL THEN -amount
                ELSE 0 END), 0) AS s
             FROM transactions WHERE program_id = ? AND status = 'posted'",
            [$programId]
        )->getRow()->s ?? '0');
        if ($postImmediately && bccomp(bcadd($spentSum, $totalAmount, 2), $receivedSum, 2) > 0) {
            throw new RuntimeException('Total pengeluaran melebihi dana yang sudah cair (' . rupiah($receivedSum) . ') (BR-07).');
        }

        $year        = (int) substr($txnDate, 0, 4);
        $docNo       = ! empty($payload['doc_no']) ? trim((string) $payload['doc_no']) : $this->nextDocNo($programId, 'BK', $year);
        $uniqueCats  = array_values(array_unique($catIds));
        $headerCatId = count($uniqueCats) === 1 ? $uniqueCats[0] : null;
        $now         = date('Y-m-d H:i:s');

        $db->table('transactions')->insert([
            'program_id'  => $programId,
            'account_id'  => (int) $cashRow['id'],
            'period_id'   => (int) $period['id'],
            'txn_date'    => $txnDate,
            'direction'   => 'OUT',
            'txn_type'    => $txnType,
            'category_id' => $headerCatId,
            'doc_no'      => $docNo,
            'seq_no'      => $cashLock['nextSeq'],
            'description' => $desc,
            'amount'      => $totalAmount,
            'payee_id'    => $payeeId,
            'status'      => 'draft',
            'created_by'  => $userId,
            'notes'       => $notes,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $txnId = (int) $db->insertID();

        $createdItemIds = [];
        foreach ($normalizedItems as $it) {
            $db->table('transaction_items')->insert($it + [
                'transaction_id' => $txnId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $createdItemIds[] = ['id' => (int) $db->insertID(), 'item' => $it];
        }

        // Hitung pajak otomatis lewat TaxCalculator
        $taxLines = $this->calculateTaxesForPayload($txnDate, $totalAmount, $headerCatId, $payeeId);
        foreach ($taxLines as $l) {
            $override = $taxOverrides[$l['tax_code']] ?? null;
            $taxAmt   = $l['tax_amount'];
            $isOver   = 0;
            $ovReason = null;
            $ovBy     = null;
            if ($override !== null && $override['tax_amount'] !== '') {
                $newAmt = parse_money($override['tax_amount']);
                if (bccomp($newAmt, $taxAmt, 2) !== 0) {
                    if (trim($override['reason'] ?? '') === '') {
                        throw new RuntimeException("Alasan penggantian pajak {$l['tax_code']} wajib diisi (BR-14).");
                    }
                    $taxAmt   = $newAmt;
                    $isOver   = 1;
                    $ovReason = trim($override['reason']);
                    $ovBy     = $userId;
                }
            }

            $db->table('transaction_taxes')->insert([
                'transaction_id'  => $txnId,
                'tax_type_id'     => $l['tax_type_id'],
                'rule_id'         => $l['rule_id'],
                'rule_snapshot'   => json_encode($l['rule_snapshot'], JSON_UNESCAPED_UNICODE),
                'base_amount'     => $l['base_amount'],
                'rate'            => $l['rate'],
                'tax_amount'      => $taxAmt,
                'is_overridden'   => $isOver,
                'override_reason' => $ovReason,
                'overridden_by'   => $ovBy,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }

        if ($postImmediately) {
            $db->table('transactions')->where('id', $txnId)->update([
                'status'      => 'posted',
                'approved_by' => $userId,
                'posted_at'   => $now,
                'updated_at'  => $now,
            ]);

            // BR-12: Barang bertanda aset otomatis masuk Buku Inventaris
            $this->syncAssetsForTransaction($programId, $txnDate, $createdItemIds);
        }

        (new AuditService($db))->log('transactions', $txnId, $postImmediately ? 'post_expense' : 'create_draft', null, [
            'doc_no' => $docNo, 'amount' => $totalAmount, 'items_count' => count($normalizedItems), 'taxes_count' => count($taxLines),
        ], $userId);

        $db->transComplete();

        return $txnId;
    }

    /** Setujui dan posting transaksi draft (dengan pemisahan wewenang bila require_approval = 1). */
    public function approveAndPostDraft(int $programId, int $txnId, int $approverId, string $role): void
    {
        $db  = $this->db();
        $txn = $db->table('transactions')->where(['id' => $txnId, 'program_id' => $programId])->get()->getRowArray();
        if (! $txn) {
            throw new RuntimeException('Transaksi tidak ditemukan.');
        }
        if ($txn['status'] === 'posted') {
            throw new RuntimeException('Transaksi sudah berstatus posted.');
        }
        $prog = $db->table('programs')->where('id', $programId)->get()->getRowArray();
        if (! empty($prog['require_approval']) && (int) $txn['created_by'] === $approverId && $role !== 'admin') {
            throw new RuntimeException('Bendahara tidak dapat menyetujui transaksinya sendiri. Minta persetujuan Ketua P2SP.');
        }

        $db->transException(true)->transStart();
        $lock = $this->lockAccountAndGetBalance((int) $txn['account_id']);
        if ($txn['direction'] === 'OUT' && bccomp($lock['balance'], (string) $txn['amount'], 2) < 0) {
            throw new RuntimeException('Saldo kas tidak cukup untuk memposting transaksi ini.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('transactions')->where('id', $txnId)->update([
            'status'      => 'posted',
            'approved_by' => $approverId,
            'posted_at'   => $now,
            'updated_at'  => $now,
        ]);

        $items = $db->table('transaction_items')->where('transaction_id', $txnId)->get()->getResultArray();
        $wrapped = array_map(static fn ($it) => ['id' => (int) $it['id'], 'item' => $it], $items);
        $this->syncAssetsForTransaction($programId, (string) $txn['txn_date'], $wrapped);

        (new AuditService($db))->log('transactions', $txnId, 'approve_post', $txn, ['status' => 'posted', 'approved_by' => $approverId], $approverId);
        $db->transComplete();
    }

    /** Pembalikan transaksi posted (BR-08: transaksi posted tidak pernah dihapus/diedit). */
    public function reverseTransaction(int $programId, int $txnId, string $reversalDate, string $reason, int $userId): int
    {
        $reason = trim($reason);
        if (strlen($reason) < 5) {
            throw new RuntimeException('Alasan pembalikan wajib diisi (minimal 5 karakter).');
        }

        $db   = $this->db();
        $orig = $db->table('transactions')->where(['id' => $txnId, 'program_id' => $programId])->get()->getRowArray();
        if (! $orig || $orig['status'] !== 'posted') {
            throw new RuntimeException('Hanya transaksi berstatus posted yang dapat dibalik.');
        }
        if ($db->table('transactions')->where('reversal_of_id', $txnId)->countAllResults() > 0) {
            throw new RuntimeException('Transaksi ini sudah pernah dibalik sebelumnya.');
        }

        $db->transException(true)->transStart();
        $period  = $this->resolveOpenPeriod($programId, $reversalDate);
        $lock    = $this->lockAccountAndGetBalance((int) $orig['account_id']);
        $newDir  = $orig['direction'] === 'IN' ? 'OUT' : 'IN';
        if ($newDir === 'OUT' && bccomp($lock['balance'], (string) $orig['amount'], 2) < 0) {
            throw new RuntimeException('Saldo rekening tidak cukup untuk membalik transaksi penerimaan ini.');
        }

        $year  = (int) substr($reversalDate, 0, 4);
        $docNo = $this->nextDocNo($programId, 'REV', $year);
        $now   = date('Y-m-d H:i:s');

        $db->table('transactions')->insert([
            'program_id'     => $programId,
            'account_id'     => (int) $orig['account_id'],
            'period_id'      => (int) $period['id'],
            'txn_date'       => $reversalDate,
            'direction'      => $newDir,
            'txn_type'       => 'reversal',
            'category_id'    => $orig['category_id'],
            'doc_no'         => $docNo,
            'seq_no'         => $lock['nextSeq'],
            'description'    => "Pembalikan {$orig['doc_no']}: {$reason}",
            'amount'         => $orig['amount'],
            'payee_id'       => $orig['payee_id'],
            'reversal_of_id' => $txnId,
            'status'         => 'draft',
            'created_by'     => $userId,
            'notes'          => $reason,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $revId = (int) $db->insertID();

        $db->table('transactions')->where('id', $revId)->update([
            'status'      => 'posted',
            'approved_by' => $userId,
            'posted_at'   => $now,
            'updated_at'  => $now,
        ]);

        (new AuditService($db))->log('transactions', $revId, 'reverse', $orig, ['reversal_of_id' => $txnId, 'doc_no' => $docNo, 'reason' => $reason], $userId);
        $db->transComplete();

        return $revId;
    }

    /** Helper hitung pratinjau pajak berdasarkan kategori + profil pajak penerima. */
    public function calculateTaxesForPayload(string $txnDate, string $amount, ?int $categoryId, ?int $payeeId): array
    {
        if (! $categoryId) {
            return [];
        }
        $db  = $this->db();
        $cat = $db->table('cost_categories')->where('id', $categoryId)->get()->getRowArray();
        if (! $cat) {
            return [];
        }

        $payeeKind = null;
        $hasNpwp   = false;
        $taxGroup  = null;
        if ($payeeId) {
            $p = $db->table('payees p')
                ->select('p.kind, tp.has_npwp, tp.tax_group')
                ->join('payee_tax_profiles tp', 'tp.payee_id = p.id', 'left')
                ->where('p.id', $payeeId)
                ->get()->getRowArray();
            if ($p) {
                $payeeKind = $p['kind'];
                $hasNpwp   = (bool) ($p['has_npwp'] ?? false);
                $taxGroup  = $p['tax_group'] ?? null;
            }
        }

        return (new TaxCalculator($db))->calculate([
            'txn_date'   => $txnDate,
            'amount'     => $amount,
            'category'   => $cat['code'],
            'payee_kind' => $payeeKind,
            'has_npwp'   => $hasNpwp,
            'tax_group'  => $taxGroup,
        ]);
    }

    private function syncAssetsForTransaction(int $programId, string $acquiredDate, array $createdItems): void
    {
        $db  = $this->db();
        $now = date('Y-m-d H:i:s');
        foreach ($createdItems as $entry) {
            $it = $entry['item'];
            if (empty($it['is_asset'])) {
                continue;
            }
            $exists = $db->table('assets')->where('transaction_item_id', $entry['id'])->countAllResults() > 0;
            if ($exists) {
                continue;
            }
            $db->table('assets')->insert([
                'program_id'          => $programId,
                'acquired_date'       => $acquiredDate,
                'name'                => $it['item_name'],
                'qty'                 => $it['qty'],
                'unit'                => $it['unit'] ?? null,
                'unit_price'          => $it['unit_price'],
                'acquisition_value'   => $it['line_total'],
                'condition'           => 'Baik',
                'transaction_item_id' => $entry['id'],
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }
    }
}
