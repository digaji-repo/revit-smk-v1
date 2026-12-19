<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Mengompilasi data laporan keuangan bulanan, buku pajak, dan kuitansi dari Single Source of Truth.
 */
final class ReportService
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    private function db(): BaseConnection
    {
        return $this->db ?? db_connect();
    }

    public function getOfficials(int $programId): array
    {
        $out = [];
        foreach ($this->db()->table('program_officials')->where('program_id', $programId)->get()->getResultArray() as $o) {
            $out[$o['role']] = $o;
        }

        return $out;
    }

    public function getMonthlyReportData(int $programId, array $period): array
    {
        $db       = $this->db();
        $periodId = (int) $period['id'];
        $program  = $db->table('programs')->where('id', $programId)->get()->getRowArray();
        $school   = $db->table('schools')->where('id', (int) $program['school_id'])->get()->getRowArray();
        $officials = $this->getOfficials($programId);

        $bankAcc = $db->table('accounts')->where(['program_id' => $programId, 'type' => 'BANK'])->get()->getRowArray();
        $cashAcc = $db->table('accounts')->where(['program_id' => $programId, 'type' => 'CASH'])->get()->getRowArray();

        $startDate = sprintf('%04d-%02d-01', (int) $period['year'], (int) $period['month']);
        $endDate   = date('Y-m-t', strtotime($startDate));

        $balBefore = function (?array $acc) use ($db, $startDate): string {
            if (! $acc) return '0.00';
            $r = $db->query('SELECT saldo FROM v_ledger WHERE account_id = ? AND txn_date < ? ORDER BY txn_date DESC, seq_no DESC, id DESC LIMIT 1', [(int) $acc['id'], $startDate])->getRow();
            return $r ? (string) $r->saldo : (string) $acc['opening_balance'];
        };
        $balEnd = function (?array $acc) use ($db, $endDate): string {
            if (! $acc) return '0.00';
            $r = $db->query('SELECT saldo FROM v_ledger WHERE account_id = ? AND txn_date <= ? ORDER BY txn_date DESC, seq_no DESC, id DESC LIMIT 1', [(int) $acc['id'], $endDate])->getRow();
            return $r ? (string) $r->saldo : (string) $acc['opening_balance'];
        };

        $bankOpening = $balBefore($bankAcc);
        $cashOpening = $balBefore($cashAcc);
        $bankClosing = $balEnd($bankAcc);
        $cashClosing = $balEnd($cashAcc);

        $bankLedger = $bankAcc
            ? $db->query('SELECT * FROM v_ledger WHERE account_id = ? AND period_id = ? ORDER BY txn_date ASC, seq_no ASC, id ASC', [(int) $bankAcc['id'], $periodId])->getResultArray()
            : [];
        $cashLedger = $cashAcc
            ? $db->query('SELECT * FROM v_ledger WHERE account_id = ? AND period_id = ? ORDER BY txn_date ASC, seq_no ASC, id ASC', [(int) $cashAcc['id'], $periodId])->getResultArray()
            : [];

        // Transaksi untuk matriks LAP. KEU BULANAN (penerimaan PSMP, penarikan bank, dan seluruh belanja)
        $txns = $db->query(
            "SELECT t.*, a.type AS account_type, p.name AS payee_name
             FROM transactions t
             JOIN accounts a ON a.id = t.account_id
             LEFT JOIN payees p ON p.id = t.payee_id
             WHERE t.program_id = ? AND t.period_id = ? AND t.status = 'posted'
               AND NOT (a.type = 'BANK' AND t.txn_type = 'cash_withdrawal')
             ORDER BY t.txn_date ASC, t.seq_no ASC, t.id ASC",
            [$programId, $periodId]
        )->getResultArray();

        $txnIds = array_map(static fn ($t) => (int) $t['id'], $txns);
        $itemsByTxn = [];
        if ($txnIds !== []) {
            $items = $db->table('transaction_items i')
                ->select('i.*, c.code AS cat_code')
                ->join('cost_categories c', 'c.id = i.category_id', 'left')
                ->whereIn('i.transaction_id', $txnIds)
                ->orderBy('i.line_no', 'ASC')
                ->get()->getResultArray();
            foreach ($items as $it) {
                $itemsByTxn[(int) $it['transaction_id']][] = $it;
            }
        }

        // Total kategori (a, b, c, d)
        $catTotals = ['a' => '0.00', 'b' => '0.00', 'c' => '0.00', 'd' => '0.00'];
        $catRows = $db->query(
            'SELECT category_code, SUM(total) AS total FROM v_monthly_cost WHERE program_id = ? AND year = ? AND month = ? GROUP BY category_code',
            [$programId, (int) $period['year'], (int) $period['month']]
        )->getResultArray();
        foreach ($catRows as $cr) {
            $catTotals[$cr['category_code']] = (string) $cr['total'];
        }
        $totalExpense = bcadd(bcadd($catTotals['a'], $catTotals['b'], 2), bcadd($catTotals['c'], $catTotals['d'], 2), 2);

        $taxBook = $this->getTaxBookRows($programId, $periodId);

        return [
            'school'       => $school,
            'program'      => $program,
            'period'       => $period,
            'periodLabel'  => strtoupper(nama_bulan((int) $period['month'])) . ' ' . $period['year'],
            'endDate'      => $endDate,
            'officials'    => $officials,
            'bankOpening'  => $bankOpening,
            'cashOpening'  => $cashOpening,
            'bankClosing'  => $bankClosing,
            'cashClosing'  => $cashClosing,
            'bkuClosing'   => bcadd($bankClosing, $cashClosing, 2),
            'bankLedger'   => $bankLedger,
            'cashLedger'   => $cashLedger,
            'bkuRows'      => $this->getBkuRows($programId, $periodId),
            'txns'         => $txns,
            'itemsByTxn'   => $itemsByTxn,
            'catTotals'    => $catTotals,
            'totalExpense' => $totalExpense,
            'taxBook'      => $taxBook,
        ];
    }

    /** Data ekspor untuk buku tunggal (Buku Bank, BKT, BKU, Buku Pajak) — bisa 1 periode atau semua periode. */
    public function getBookExportData(int $programId, ?int $periodId = null): array
    {
        $db = $this->db();
        if ($periodId) {
            $period = $db->table('periods')->where(['id' => $periodId, 'program_id' => $programId])->get()->getRowArray();
            if ($period) {
                return $this->getMonthlyReportData($programId, $period);
            }
        }

        $program   = $db->table('programs')->where('id', $programId)->get()->getRowArray();
        $school    = $db->table('schools')->where('id', (int) $program['school_id'])->get()->getRowArray();
        $officials = $this->getOfficials($programId);
        $bankAcc   = $db->table('accounts')->where(['program_id' => $programId, 'type' => 'BANK'])->get()->getRowArray();
        $cashAcc   = $db->table('accounts')->where(['program_id' => $programId, 'type' => 'CASH'])->get()->getRowArray();

        $bankLedger = $bankAcc
            ? $db->query('SELECT * FROM v_ledger WHERE account_id = ? ORDER BY txn_date ASC, seq_no ASC, id ASC', [(int) $bankAcc['id']])->getResultArray()
            : [];
        $cashLedger = $cashAcc
            ? $db->query('SELECT * FROM v_ledger WHERE account_id = ? ORDER BY txn_date ASC, seq_no ASC, id ASC', [(int) $cashAcc['id']])->getResultArray()
            : [];

        $bankOpening = $bankAcc ? (string) $bankAcc['opening_balance'] : '0.00';
        $cashOpening = $cashAcc ? (string) $cashAcc['opening_balance'] : '0.00';
        $bankClosing = $bankLedger !== [] ? (string) $bankLedger[array_key_last($bankLedger)]['saldo'] : $bankOpening;
        $cashClosing = $cashLedger !== [] ? (string) $cashLedger[array_key_last($cashLedger)]['saldo'] : $cashOpening;

        $cashIds    = array_map(static fn ($r) => (int) $r['id'], $cashLedger);
        $itemsByTxn = [];
        if ($cashIds !== []) {
            $items = $db->table('transaction_items i')
                ->select('i.*, c.code AS cat_code')
                ->join('cost_categories c', 'c.id = i.category_id', 'left')
                ->whereIn('i.transaction_id', $cashIds)
                ->orderBy('i.line_no', 'ASC')
                ->get()->getResultArray();
            foreach ($items as $it) {
                $itemsByTxn[(int) $it['transaction_id']][] = $it;
            }
        }

        $catTotals = ['a' => '0.00', 'b' => '0.00', 'c' => '0.00', 'd' => '0.00'];
        $catRows   = $db->query('SELECT category_code, SUM(total) AS total FROM v_monthly_cost WHERE program_id = ? GROUP BY category_code', [$programId])->getResultArray();
        foreach ($catRows as $cr) {
            $catTotals[$cr['category_code']] = (string) $cr['total'];
        }
        $totalExpense = bcadd(bcadd($catTotals['a'], $catTotals['b'], 2), bcadd($catTotals['c'], $catTotals['d'], 2), 2);

        return [
            'school'       => $school,
            'program'      => $program,
            'period'       => null,
            'periodLabel'  => 'SEMUA PERIODE — TAHUN ' . $program['fiscal_year'],
            'endDate'      => date('Y-m-d'),
            'officials'    => $officials,
            'bankOpening'  => $bankOpening,
            'cashOpening'  => $cashOpening,
            'bankClosing'  => $bankClosing,
            'cashClosing'  => $cashClosing,
            'bkuClosing'   => bcadd($bankClosing, $cashClosing, 2),
            'bankLedger'   => $bankLedger,
            'cashLedger'   => $cashLedger,
            'bkuRows'      => $this->getBkuRows($programId, null),
            'txns'         => [],
            'itemsByTxn'   => $itemsByTxn,
            'catTotals'    => $catTotals,
            'totalExpense' => $totalExpense,
            'taxBook'      => $this->getTaxBookRows($programId, null),
        ];
    }

    public function getBkuRows(int $programId, ?int $periodId = null): array
    {
        $bind = [$programId];
        $sql  = "SELECT t.id, t.txn_date, t.seq_no, t.doc_no, t.txn_type, t.direction, t.description, t.amount,
                        a.type AS account_type, c.code AS cat_code, c.name AS cat_name
                 FROM transactions t
                 JOIN accounts a ON a.id = t.account_id
                 LEFT JOIN cost_categories c ON c.id = t.category_id
                 WHERE t.program_id = ? AND t.status = 'posted'
                   AND NOT (a.type = 'CASH' AND t.txn_type = 'cash_withdrawal')";
        if ($periodId) {
            $sql .= ' AND t.period_id = ?';
            $bind[] = $periodId;
        }
        $sql .= ' ORDER BY t.txn_date ASC, t.id ASC';

        return $this->db()->query($sql, $bind)->getResultArray();
    }

    /** Daftar baris Buku Pembantu Pajak (dikelompokkan per kuitansi/transaksi, lengkap dengan kolom Terima Toko). */
    public function getTaxBookRows(int $programId, ?int $periodId = null): array
    {
        $bind = [$programId];
        $sql  = "SELECT t.id AS transaction_id, t.txn_date, t.doc_no, t.description, t.amount AS gross_amount,
                        p.name AS payee_name, p.owner_name, p.nik AS payee_nik, tp.npwp AS payee_npwp,
                        x.id AS tax_row_id, tt.code AS tax_code, x.base_amount, x.rate, x.tax_amount,
                        x.is_overridden, x.override_reason, x.deposit_id, td.ntpn, td.deposit_date
                 FROM transaction_taxes x
                 JOIN transactions t ON t.id = x.transaction_id
                 JOIN tax_types tt ON tt.id = x.tax_type_id
                 LEFT JOIN payees p ON p.id = t.payee_id
                 LEFT JOIN payee_tax_profiles tp ON tp.payee_id = p.id
                 LEFT JOIN tax_deposits td ON td.id = x.deposit_id
                 WHERE t.program_id = ? AND t.status = 'posted'";
        if ($periodId) {
            $sql .= ' AND t.period_id = ?';
            $bind[] = $periodId;
        }
        $sql .= ' ORDER BY t.txn_date ASC, t.seq_no ASC, t.id ASC, tt.sort_order ASC';
        $raw = $this->db()->query($sql, $bind)->getResultArray();

        $grouped = [];
        foreach ($raw as $r) {
            $tid = (int) $r['transaction_id'];
            if (! isset($grouped[$tid])) {
                $grouped[$tid] = [
                    'transaction_id' => $tid,
                    'txn_date'       => $r['txn_date'],
                    'doc_no'         => $r['doc_no'],
                    'description'    => $r['description'],
                    'payee_name'     => $r['payee_name'],
                    'owner_name'     => $r['owner_name'],
                    'payee_nik'      => $r['payee_nik'],
                    'payee_npwp'     => $r['payee_npwp'],
                    'gross_amount'   => (string) $r['gross_amount'],
                    'dpp'            => '0.00',
                    'PPN'            => '0.00',
                    'PPH22'          => '0.00',
                    'PPH21'          => '0.00',
                    'PPH4_2'         => '0.00',
                    'PPH23'          => '0.00',
                    'total_tax'      => '0.00',
                    'net_payee'      => (string) $r['gross_amount'],
                    'has_override'   => false,
                    'all_deposited'  => true,
                    'ntpn_list'      => [],
                ];
            }
            $code = (string) $r['tax_code'];
            if (bccomp($grouped[$tid]['dpp'], '0', 2) === 0 || $code === 'PPN') {
                $grouped[$tid]['dpp'] = (string) $r['base_amount'];
            }
            if (isset($grouped[$tid][$code])) {
                $grouped[$tid][$code] = bcadd($grouped[$tid][$code], (string) $r['tax_amount'], 2);
            }
            $grouped[$tid]['total_tax'] = bcadd($grouped[$tid]['total_tax'], (string) $r['tax_amount'], 2);
            $grouped[$tid]['net_payee'] = bcsub($grouped[$tid]['gross_amount'], $grouped[$tid]['total_tax'], 2);
            if (! empty($r['is_overridden'])) {
                $grouped[$tid]['has_override'] = true;
            }
            if (empty($r['deposit_id'])) {
                $grouped[$tid]['all_deposited'] = false;
            } elseif (! empty($r['ntpn'])) {
                $grouped[$tid]['ntpn_list'][] = $r['ntpn'];
            }
        }

        return array_values($grouped);
    }
}
