<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;

class GeneralLedgerController extends BaseController
{
    public function index(): string
    {
        $pid      = $this->programId();
        $periods  = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();
        $periodId = $this->request->getGet('period_id') ? (int) $this->request->getGet('period_id') : ($periods[0]['id'] ?? null);

        $selectedPeriod = null;
        foreach ($periods as $p) {
            if ((int) $p['id'] === (int) $periodId) {
                $selectedPeriod = $p;
                break;
            }
        }

        // Ambil transaksi gabungan untuk BKU (Dana masuk bank, penarikan tunai, dan seluruh belanja kas)
        $bind = [$pid];
        $sql  = "SELECT t.id, t.txn_date, t.seq_no, t.doc_no, t.txn_type, t.direction, t.description, t.amount,
                        a.type AS account_type, c.code AS cat_code, c.name AS cat_name
                 FROM transactions t
                 JOIN accounts a ON a.id = t.account_id
                 LEFT JOIN cost_categories c ON c.id = t.category_id
                 WHERE t.program_id = ? AND t.status = 'posted'
                   AND NOT (a.type = 'CASH' AND t.txn_type = 'cash_withdrawal')";
        if ($selectedPeriod) {
            $sql .= ' AND t.period_id = ?';
            $bind[] = (int) $selectedPeriod['id'];
        }
        $sql .= ' ORDER BY t.txn_date ASC, t.id ASC';
        $rows = $this->db->query($sql, $bind)->getResultArray();

        // Hitung saldo kas & bank akhir pada periode terpilih (untuk Berita Acara Penutupan Kas)
        $cutoff = $selectedPeriod
            ? sprintf('%04d-%02d-31', (int) $selectedPeriod['year'], (int) $selectedPeriod['month'])
            : '9999-12-31';

        $balOf = function (string $accType) use ($pid, $cutoff): string {
            $acc = $this->db->table('accounts')->where(['program_id' => $pid, 'type' => $accType])->get()->getRowArray();
            if (! $acc) {
                return '0.00';
            }
            $r = $this->db->query(
                'SELECT saldo FROM v_ledger WHERE account_id = ? AND txn_date <= ? ORDER BY txn_date DESC, seq_no DESC, id DESC LIMIT 1',
                [(int) $acc['id'], $cutoff]
            )->getRow();

            return $r ? (string) $r->saldo : (string) $acc['opening_balance'];
        };

        $bankSaldo = $balOf('BANK');
        $cashSaldo = $balOf('CASH');
        $bkuSaldo  = bcadd($bankSaldo, $cashSaldo, 2);

        // Rekap kategori per periode
        $catSummary = ['a' => '0.00', 'b' => '0.00', 'c' => '0.00', 'd' => '0.00'];
        if ($selectedPeriod) {
            $cats = $this->db->query(
                'SELECT category_code, SUM(total) AS total FROM v_monthly_cost WHERE program_id = ? AND year = ? AND month = ? GROUP BY category_code',
                [$pid, (int) $selectedPeriod['year'], (int) $selectedPeriod['month']]
            )->getResultArray();
        } else {
            $cats = $this->db->query(
                'SELECT category_code, SUM(total) AS total FROM v_monthly_cost WHERE program_id = ? GROUP BY category_code',
                [$pid]
            )->getResultArray();
        }
        foreach ($cats as $cs) {
            $catSummary[$cs['category_code']] = (string) $cs['total'];
        }

        return $this->render('finance/bku', [
            'title'          => 'Buku Kas Umum (BKU)',
            'periods'        => $periods,
            'selectedPeriod' => $selectedPeriod,
            'rows'           => $rows,
            'bankSaldo'      => $bankSaldo,
            'cashSaldo'      => $cashSaldo,
            'bkuSaldo'       => $bkuSaldo,
            'catSummary'     => $catSummary,
        ]);
    }
}
