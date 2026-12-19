<?php

declare(strict_types=1);

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\AttachmentService;
use App\Services\PostTransactionService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class CashBookController extends BaseController
{
    public function index(): string
    {
        $pid      = $this->programId();
        $periodId = $this->request->getGet('period_id') ? (int) $this->request->getGet('period_id') : null;
        $search   = trim((string) $this->request->getGet('q'));

        $cash    = $this->db->table('accounts')->where(['program_id' => $pid, 'type' => 'CASH'])->get()->getRowArray();
        $periods = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();

        $rows        = [];
        $drafts      = [];
        $itemsByTxn  = [];
        $taxesByTxn  = [];
        $attachCount = [];
        $totalIn     = '0.00';
        $totalOut    = '0.00';
        $lastBalance = $cash ? (string) $cash['opening_balance'] : '0.00';

        if ($cash) {
            $sql  = 'SELECT v.*, p.name AS payee_name, t.reversal_of_id FROM v_ledger v
                     JOIN transactions t ON t.id = v.id
                     LEFT JOIN payees p ON p.id = t.payee_id
                     WHERE v.account_id = ?';
            $bind = [(int) $cash['id']];
            if ($periodId) {
                $sql .= ' AND v.period_id = ?';
                $bind[] = $periodId;
            }
            if ($search !== '') {
                $sql .= ' AND (v.doc_no LIKE ? OR v.description LIKE ? OR p.name LIKE ?)';
                $like = "%{$search}%";
                array_push($bind, $like, $like, $like);
            }
            $sql .= ' ORDER BY v.txn_date ASC, v.seq_no ASC, v.id ASC';
            $rows = $this->db->query($sql, $bind)->getResultArray();

            $txnIds = array_map(static fn ($r) => (int) $r['id'], $rows);
            foreach ($rows as $r) {
                if ($r['masuk'] !== null) {
                    $totalIn = bcadd($totalIn, (string) $r['masuk'], 2);
                }
                if ($r['keluar'] !== null) {
                    $totalOut = bcadd($totalOut, (string) $r['keluar'], 2);
                }
                $lastBalance = (string) $r['saldo'];
            }

            if ($txnIds !== []) {
                $items = $this->db->table('transaction_items i')
                    ->select('i.*, c.code AS cat_code, c.name AS cat_name')
                    ->join('cost_categories c', 'c.id = i.category_id', 'left')
                    ->whereIn('i.transaction_id', $txnIds)
                    ->orderBy('i.line_no', 'ASC')
                    ->get()->getResultArray();
                foreach ($items as $it) {
                    $itemsByTxn[(int) $it['transaction_id']][] = $it;
                }

                $taxes = $this->db->table('transaction_taxes x')
                    ->select('x.*, tt.code AS tax_code')
                    ->join('tax_types tt', 'tt.id = x.tax_type_id')
                    ->whereIn('x.transaction_id', $txnIds)
                    ->get()->getResultArray();
                foreach ($taxes as $tx) {
                    $taxesByTxn[(int) $tx['transaction_id']][] = $tx;
                }

                $atts = $this->db->table('attachments')
                    ->select('entity_id, COUNT(*) AS cnt')
                    ->where('entity_type', 'transaction')
                    ->whereIn('entity_id', $txnIds)
                    ->groupBy('entity_id')
                    ->get()->getResultArray();
                foreach ($atts as $a) {
                    $attachCount[(int) $a['entity_id']] = (int) $a['cnt'];
                }
            }

            // Draft yang menunggu persetujuan / posting
            $drafts = $this->db->table('transactions t')
                ->select('t.*, p.name AS payee_name, u.name AS creator_name')
                ->join('payees p', 'p.id = t.payee_id', 'left')
                ->join('users u', 'u.id = t.created_by', 'left')
                ->where(['t.account_id' => (int) $cash['id'], 't.status' => 'draft'])
                ->orderBy('t.id', 'DESC')
                ->get()->getResultArray();
        }

        $sid        = $this->schoolId();
        $categories = $this->db->table('cost_categories')->where('is_active', 1)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $payees     = $this->db->table('payees p')
            ->select('p.id, p.name, p.kind, tp.has_npwp, tp.tax_group')
            ->join('payee_tax_profiles tp', 'tp.payee_id = p.id', 'left')
            ->where('p.school_id', $sid)
            ->orderBy('p.name', 'ASC')
            ->get()->getResultArray();
        $rpdItems = $this->db->table('rpd_items ri')
            ->select('ri.id, ri.code, ri.description, r.rpd_no')
            ->join('rpd r', 'r.id = ri.rpd_id')
            ->where('r.program_id', $pid)
            ->orderBy('ri.sort_order', 'ASC')
            ->get()->getResultArray();
        $openPeriods = array_values(array_filter($periods, static fn ($p) => $p['status'] === 'open'));

        return $this->render('finance/cash_book', [
            'title'       => 'Buku Kas Tunai (BKT)',
            'cash'        => $cash,
            'periods'     => $periods,
            'openPeriods' => $openPeriods,
            'categories'  => $categories,
            'payees'      => $payees,
            'rpdItems'    => $rpdItems,
            'periodId'    => $periodId,
            'search'      => $search,
            'rows'        => $rows,
            'drafts'      => $drafts,
            'itemsByTxn'  => $itemsByTxn,
            'taxesByTxn'  => $taxesByTxn,
            'attachCount' => $attachCount,
            'totalIn'     => $totalIn,
            'totalOut'    => $totalOut,
            'lastBalance' => $lastBalance,
        ]);
    }

    public function createForm(): string
    {
        $pid = $this->programId();
        $sid = $this->schoolId();

        $categories = $this->db->table('cost_categories')->where('is_active', 1)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $payees     = $this->db->table('payees p')
            ->select('p.id, p.name, p.kind, tp.has_npwp, tp.tax_group')
            ->join('payee_tax_profiles tp', 'tp.payee_id = p.id', 'left')
            ->where('p.school_id', $sid)
            ->orderBy('p.name', 'ASC')
            ->get()->getResultArray();
        $rpdItems = $this->db->table('rpd_items ri')
            ->select('ri.id, ri.code, ri.description, r.rpd_no')
            ->join('rpd r', 'r.id = ri.rpd_id')
            ->where('r.program_id', $pid)
            ->orderBy('ri.sort_order', 'ASC')
            ->get()->getResultArray();
        $openPeriods = $this->db->table('periods')->where(['program_id' => $pid, 'status' => 'open'])->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();

        $cashBalance = '0.00';
        $cash = $this->db->table('accounts')->where(['program_id' => $pid, 'type' => 'CASH'])->get()->getRowArray();
        if ($cash) {
            $row = $this->db->query('SELECT saldo FROM v_ledger WHERE account_id = ? ORDER BY txn_date DESC, seq_no DESC, id DESC LIMIT 1', [(int) $cash['id']])->getRow();
            $cashBalance = $row ? (string) $row->saldo : (string) $cash['opening_balance'];
        }

        return $this->render('finance/expense_form', [
            'title'       => 'Catat Belanja Tunai (BKT)',
            'categories'  => $categories,
            'payees'      => $payees,
            'rpdItems'    => $rpdItems,
            'openPeriods' => $openPeriods,
            'cashBalance' => $cashBalance,
        ]);
    }

    public function storeExpense(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('finance.write')) {
            return $r;
        }
        $pid = $this->programId();
        $postNames = (array) $this->request->getPost('item_name');
        $postQtys  = (array) $this->request->getPost('item_qty');
        $postUnits = (array) $this->request->getPost('item_unit');
        $postPrice = (array) $this->request->getPost('item_unit_price');
        $postCats  = (array) $this->request->getPost('item_category_id');
        $postAsset = (array) $this->request->getPost('item_is_asset');
        $postRpd   = (array) $this->request->getPost('item_rpd_item_id');

        $items = [];
        foreach ($postNames as $i => $nm) {
            if (trim((string) $nm) === '') {
                continue;
            }
            $items[] = [
                'item_name'   => (string) $nm,
                'qty'         => (string) ($postQtys[$i] ?? '1'),
                'unit'        => (string) ($postUnits[$i] ?? ''),
                'unit_price'  => (string) ($postPrice[$i] ?? '0'),
                'category_id' => (int) ($postCats[$i] ?? 0),
                'is_asset'    => ! empty($postAsset[$i]) ? 1 : 0,
                'rpd_item_id' => ! empty($postRpd[$i]) ? (int) $postRpd[$i] : null,
            ];
        }

        $overrides = [];
        $ovCodes   = (array) $this->request->getPost('tax_override_code');
        $ovAmts    = (array) $this->request->getPost('tax_override_amount');
        $ovReasons = (array) $this->request->getPost('tax_override_reason');
        foreach ($ovCodes as $idx => $code) {
            if (trim((string) ($ovAmts[$idx] ?? '')) !== '') {
                $overrides[(string) $code] = [
                    'tax_amount' => (string) $ovAmts[$idx],
                    'reason'     => (string) ($ovReasons[$idx] ?? ''),
                ];
            }
        }

        $requireApproval = ! empty($this->activeProgram['require_approval']);
        $postNow         = $this->request->getPost('save_mode') !== 'draft' && ! ($requireApproval && $this->currentRole === 'bendahara');

        try {
            $txnId = (new PostTransactionService($this->db))->recordExpense(
                $pid,
                [
                    'txn_date'    => (string) $this->request->getPost('txn_date'),
                    'txn_type'    => (string) ($this->request->getPost('txn_type') ?: 'expense'),
                    'description' => (string) $this->request->getPost('description'),
                    'payee_id'    => $this->request->getPost('payee_id') ? (int) $this->request->getPost('payee_id') : null,
                    'notes'       => (string) $this->request->getPost('notes'),
                ],
                $items,
                (int) $this->currentUser['id'],
                $postNow,
                $overrides ?: null
            );

            $file = $this->request->getFile('proof_file');
            if ($file && $file->isValid() && ! $file->hasMoved()) {
                (new AttachmentService())->store('transaction', $txnId, $file, (int) $this->currentUser['id']);
            }

            $msg = $postNow ? 'Belanja tunai berhasil diposting ke BKT, BKU, dan Buku Pajak.' : 'Transaksi disimpan sebagai Draft menunggu persetujuan Ketua P2SP.';

            return redirect()->to('/bkt')->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(int $id): string
    {
        $pid = $this->programId();
        $txn = $this->db->table('transactions t')
            ->select('t.*, a.name AS account_name, a.type AS account_type, p.name AS payee_name, p.kind AS payee_kind, tp.has_npwp, tp.npwp, u.name AS creator_name, ap.name AS approver_name')
            ->join('accounts a', 'a.id = t.account_id')
            ->join('payees p', 'p.id = t.payee_id', 'left')
            ->join('payee_tax_profiles tp', 'tp.payee_id = p.id', 'left')
            ->join('users u', 'u.id = t.created_by', 'left')
            ->join('users ap', 'ap.id = t.approved_by', 'left')
            ->where(['t.id' => $id, 't.program_id' => $pid])
            ->get()->getRowArray();

        if (! $txn) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Transaksi tidak ditemukan.');
        }

        $items = $this->db->table('transaction_items i')
            ->select('i.*, c.code AS cat_code, c.name AS cat_name')
            ->join('cost_categories c', 'c.id = i.category_id', 'left')
            ->where('i.transaction_id', $id)
            ->orderBy('i.line_no', 'ASC')
            ->get()->getResultArray();

        $taxes = $this->db->table('transaction_taxes x')
            ->select('x.*, tt.code AS tax_code, tt.name AS tax_name, td.ntpn, td.deposit_date')
            ->join('tax_types tt', 'tt.id = x.tax_type_id')
            ->join('tax_deposits td', 'td.id = x.deposit_id', 'left')
            ->where('x.transaction_id', $id)
            ->get()->getResultArray();

        $attachments = $this->db->table('attachments')
            ->where(['entity_type' => 'transaction', 'entity_id' => $id])
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        return $this->render('finance/transaction_show', [
            'title'       => 'Detail Transaksi ' . ($txn['doc_no'] ?: '#' . $id),
            'txn'         => $txn,
            'items'       => $items,
            'taxes'       => $taxes,
            'attachments' => $attachments,
        ]);
    }

    /** Fragmen HTML detail transaksi untuk Slide-Over Drawer. */
    public function drawer(int $id): string
    {
        $pid = $this->programId();
        $txn = $this->db->table('transactions t')
            ->select('t.*, a.name AS account_name, a.type AS account_type, p.name AS payee_name, p.kind AS payee_kind, tp.has_npwp, tp.npwp, u.name AS creator_name, ap.name AS approver_name')
            ->join('accounts a', 'a.id = t.account_id')
            ->join('payees p', 'p.id = t.payee_id', 'left')
            ->join('payee_tax_profiles tp', 'tp.payee_id = p.id', 'left')
            ->join('users u', 'u.id = t.created_by', 'left')
            ->join('users ap', 'ap.id = t.approved_by', 'left')
            ->where(['t.id' => $id, 't.program_id' => $pid])
            ->get()->getRowArray();

        if (! $txn) {
            return '<div class="p-4 text-xs text-destructive">Transaksi tidak ditemukan.</div>';
        }

        $items = $this->db->table('transaction_items i')
            ->select('i.*, c.code AS cat_code, c.name AS cat_name')
            ->join('cost_categories c', 'c.id = i.category_id', 'left')
            ->where('i.transaction_id', $id)
            ->orderBy('i.line_no', 'ASC')
            ->get()->getResultArray();

        $taxes = $this->db->table('transaction_taxes x')
            ->select('x.*, tt.code AS tax_code, tt.name AS tax_name, td.ntpn, td.deposit_date')
            ->join('tax_types tt', 'tt.id = x.tax_type_id')
            ->join('tax_deposits td', 'td.id = x.deposit_id', 'left')
            ->where('x.transaction_id', $id)
            ->get()->getResultArray();

        $attachments = $this->db->table('attachments')
            ->where(['entity_type' => 'transaction', 'entity_id' => $id])
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        return view('finance/transaction_drawer', [
            'txn'         => $txn,
            'items'       => $items,
            'taxes'       => $taxes,
            'attachments' => $attachments,
            'can'         => fn (string $ability): bool => $this->can($ability),
        ]);
    }

    public function approve(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('finance.approve')) {
            return $r;
        }
        try {
            (new PostTransactionService($this->db))->approveAndPostDraft($this->programId(), $id, (int) $this->currentUser['id'], $this->currentRole);

            return redirect()->to('/bkt')->with('success', 'Transaksi disetujui dan berhasil diposting.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function reverse(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('finance.reverse')) {
            return $r;
        }
        try {
            (new PostTransactionService($this->db))->reverseTransaction(
                $this->programId(),
                $id,
                (string) ($this->request->getPost('reversal_date') ?: date('Y-m-d')),
                (string) $this->request->getPost('reason'),
                (int) $this->currentUser['id']
            );

            return redirect()->to('/bkt')->with('success', 'Transaksi pembalik berhasil diposting.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /** Endpoint AJAX untuk pratinjau pajak real-time pada form belanja tunai. */
    public function taxPreviewApi(): ResponseInterface
    {
        $txnDate    = (string) ($this->request->getGet('txn_date') ?: date('Y-m-d'));
        $amount     = parse_money((string) ($this->request->getGet('amount') ?: '0'));
        $categoryId = $this->request->getGet('category_id') ? (int) $this->request->getGet('category_id') : null;
        $payeeId    = $this->request->getGet('payee_id') ? (int) $this->request->getGet('payee_id') : null;

        try {
            $lines = (new PostTransactionService($this->db))->calculateTaxesForPayload($txnDate, $amount, $categoryId, $payeeId);

            return $this->response->setJSON(['ok' => true, 'lines' => $lines]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => $e->getMessage()]);
        }
    }
}
