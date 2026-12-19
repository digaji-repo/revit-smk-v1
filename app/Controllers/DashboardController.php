<?php

declare(strict_types=1);

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function index(): string
    {
        if (! $this->activeProgram) {
            return $this->render('dashboard/index', ['title' => 'Dashboard', 'noProgram' => true]);
        }

        $pid    = (int) $this->activeProgram['id'];
        $budget = (string) $this->activeProgram['total_budget'];

        $balOf = function (string $type) use ($pid): string {
            $acc = $this->db->table('accounts')->where(['program_id' => $pid, 'type' => $type])->get()->getRowArray();
            if (! $acc) return '0.00';
            $r = $this->db->query('SELECT saldo FROM v_ledger WHERE account_id = ? ORDER BY txn_date DESC, seq_no DESC, id DESC LIMIT 1', [(int) $acc['id']])->getRow();
            return $r ? (string) $r->saldo : (string) $acc['opening_balance'];
        };

        $bankBalance = $balOf('BANK');
        $cashBalance = $balOf('CASH');
        $received    = (string) ($this->db->query('SELECT COALESCE(SUM(received_amount), 0) s FROM fund_tranches WHERE program_id = ?', [$pid])->getRow()->s ?? '0');
        $spent       = (string) ($this->db->query(
            "SELECT COALESCE(SUM(CASE
                WHEN direction = 'OUT' AND txn_type IN ('expense','payroll','honorarium') THEN amount
                WHEN direction = 'IN' AND txn_type = 'reversal' AND reversal_of_id IS NOT NULL THEN -amount
                ELSE 0 END), 0) s
             FROM transactions WHERE program_id = ? AND status = 'posted'",
            [$pid]
        )->getRow()->s ?? '0');
        $progress = bccomp($budget, '0', 2) > 0 ? bcdiv(bcmul($spent, '100', 4), $budget, 2) : '0.00';

        $taxUnpaid = (string) ($this->db->query(
            'SELECT COALESCE(SUM(not_deposited), 0) s FROM v_tax_summary WHERE program_id = ?',
            [$pid]
        )->getRow()->s ?? '0');

        $cats = $this->db->query(
            'SELECT category_code, category_name, SUM(total) AS total FROM v_monthly_cost WHERE program_id = ? GROUP BY category_code, category_name ORDER BY category_code',
            [$pid]
        )->getResultArray();

        $monthly = $this->db->query(
            'SELECT year, month, SUM(total) AS total FROM v_monthly_cost WHERE program_id = ? GROUP BY year, month ORDER BY year, month',
            [$pid]
        )->getResultArray();

        $recentTxns = $this->db->table('transactions t')
            ->select('t.id, t.txn_date, t.doc_no, t.description, t.direction, t.amount, t.status, a.type AS account_type')
            ->join('accounts a', 'a.id = t.account_id')
            ->where('t.program_id', $pid)
            ->orderBy('t.txn_date', 'DESC')->orderBy('t.id', 'DESC')
            ->limit(8)->get()->getResultArray();

        $unconfirmedRules = $this->db->table('tax_rules')->where(['is_active' => 1, 'needs_confirmation' => 1])->countAllResults();

        return $this->render('dashboard/index', [
            'title'            => 'Dashboard',
            'noProgram'        => false,
            'budget'           => $budget,
            'received'         => $received,
            'spent'            => $spent,
            'progress'         => $progress,
            'bankBalance'      => $bankBalance,
            'cashBalance'      => $cashBalance,
            'taxUnpaid'        => $taxUnpaid,
            'cats'             => $cats,
            'monthly'          => $monthly,
            'recentTxns'       => $recentTxns,
            'unconfirmedRules' => $unconfirmedRules,
        ]);
    }
}
