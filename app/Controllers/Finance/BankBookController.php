<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\PostTransactionService;
use CodeIgniter\HTTP\RedirectResponse;

class BankBookController extends BaseController
{
    public function index(): string
    {
        $pid      = $this->programId();
        $periodId = $this->request->getGet('period_id') ? (int) $this->request->getGet('period_id') : null;
        $bank     = $this->db->table('accounts')->where(['program_id' => $pid, 'type' => 'BANK'])->get()->getRowArray();
        $periods  = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();
        $tranches = $this->db->table('fund_tranches')->where('program_id', $pid)->orderBy('tranche_no', 'ASC')->get()->getResultArray();

        $rows = [];
        $totalIn = '0.00';
        $totalOut = '0.00';
        $lastBalance = $bank ? (string) $bank['opening_balance'] : '0.00';

        if ($bank) {
            $sql  = 'SELECT * FROM v_ledger WHERE account_id = ?';
            $bind = [(int) $bank['id']];
            if ($periodId) {
                $sql .= ' AND period_id = ?';
                $bind[] = $periodId;
            }
            $sql .= ' ORDER BY txn_date ASC, seq_no ASC, id ASC';
            $rows = $this->db->query($sql, $bind)->getResultArray();
            foreach ($rows as $r) {
                if ($r['masuk'] !== null) {
                    $totalIn = bcadd($totalIn, (string) $r['masuk'], 2);
                }
                if ($r['keluar'] !== null) {
                    $totalOut = bcadd($totalOut, (string) $r['keluar'], 2);
                }
                $lastBalance = (string) $r['saldo'];
            }
        }

        // Progres realisasi terhadap anggaran total
        $totalSpent = (string) ($this->db->query(
            "SELECT COALESCE(SUM(CASE
                WHEN direction = 'OUT' AND txn_type IN ('expense','payroll','honorarium') THEN amount
                WHEN direction = 'IN' AND txn_type = 'reversal' AND reversal_of_id IS NOT NULL THEN -amount
                ELSE 0 END), 0) s
             FROM transactions WHERE program_id = ? AND status = 'posted'",
            [$pid]
        )->getRow()->s ?? '0');
        $budget   = (string) ($this->activeProgram['total_budget'] ?? '0');
        $progress = bccomp($budget, '0', 2) > 0 ? bcdiv(bcmul($totalSpent, '100', 4), $budget, 2) : '0.00';

        return $this->render('finance/bank_book', [
            'title'       => 'Buku Bank',
            'bank'        => $bank,
            'periods'     => $periods,
            'periodId'    => $periodId,
            'tranches'    => $tranches,
            'rows'        => $rows,
            'totalIn'     => $totalIn,
            'totalOut'    => $totalOut,
            'lastBalance' => $lastBalance,
            'totalSpent'  => $totalSpent,
            'progress'    => $progress,
        ]);
    }

    public function storeTranche(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('finance.write')) {
            return $r;
        }
        try {
            (new PostTransactionService($this->db))->recordTrancheReceipt(
                $this->programId(),
                (int) $this->request->getPost('tranche_no'),
                (string) $this->request->getPost('txn_date'),
                (string) $this->request->getPost('amount'),
                trim((string) $this->request->getPost('description')),
                (int) $this->currentUser['id']
            );

            return redirect()->to('/buku-bank')->with('success', 'Dana masuk tahap berhasil dicatat di Buku Bank.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function storeWithdrawal(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('finance.write')) {
            return $r;
        }
        try {
            $res = (new PostTransactionService($this->db))->recordCashWithdrawal(
                $this->programId(),
                (string) $this->request->getPost('txn_date'),
                (string) $this->request->getPost('amount'),
                trim((string) $this->request->getPost('description')),
                (int) $this->currentUser['id']
            );

            return redirect()->to('/buku-bank')->with('success', "Penarikan tunai {$res['doc_no']} berhasil dicatat di Buku Bank dan Kas Tunai.");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
