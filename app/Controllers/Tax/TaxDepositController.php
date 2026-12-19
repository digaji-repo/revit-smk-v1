<?php

declare(strict_types=1);

namespace App\Controllers\Tax;

use App\Controllers\BaseController;
use App\Models\TaxDepositModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Rekap pajak belum disetor dan pencatatan Bukti Setor Pajak + NTPN.
 */
class TaxDepositController extends BaseController
{
    public function index(): string
    {
        $pid = $this->programId();
        $unpaid = $this->db->query(
            "SELECT x.id, x.tax_type_id, tt.code AS tax_code, tt.name AS tax_name, x.base_amount, x.tax_amount,
                    t.txn_date, t.doc_no, t.description, p.name AS payee_name, p.owner_name, p.nik
             FROM transaction_taxes x
             JOIN transactions t ON t.id = x.transaction_id
             JOIN tax_types tt ON tt.id = x.tax_type_id
             LEFT JOIN payees p ON p.id = t.payee_id
             WHERE t.program_id = ? AND t.status = 'posted' AND x.deposit_id IS NULL
             ORDER BY tt.sort_order ASC, t.txn_date ASC, t.id ASC",
            [$pid]
        )->getResultArray();

        $deposits = $this->db->query(
            "SELECT d.*, tt.code AS tax_code, tt.name AS tax_name, u.name AS creator_name,
                    (SELECT COUNT(*) FROM transaction_taxes x WHERE x.deposit_id = d.id) AS item_count
             FROM tax_deposits d
             JOIN tax_types tt ON tt.id = d.tax_type_id
             LEFT JOIN users u ON u.id = d.created_by
             WHERE d.program_id = ?
             ORDER BY d.id DESC",
            [$pid]
        )->getResultArray();

        return $this->render('tax/deposits', [
            'title'    => 'Bukti Setor Pajak & NTPN',
            'unpaid'   => $unpaid,
            'deposits' => $deposits,
        ]);
    }

    public function store(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('tax.deposit')) {
            return $r;
        }
        $pid    = $this->programId();
        $taxIds = array_map('intval', (array) $this->request->getPost('tax_ids'));
        $ntpn   = trim((string) $this->request->getPost('ntpn'));
        $bill   = trim((string) $this->request->getPost('billing_code')) ?: null;
        $date   = trim((string) $this->request->getPost('deposit_date')) ?: date('Y-m-d');
        $masa   = trim((string) $this->request->getPost('masa_pajak')) ?: substr($date, 0, 7);

        if ($taxIds === []) {
            return redirect()->back()->with('error', 'Pilih minimal satu baris pajak yang akan disetor.');
        }

        $rows = $this->db->table('transaction_taxes x')
            ->select('x.*')
            ->join('transactions t', 't.id = x.transaction_id')
            ->where('t.program_id', $pid)
            ->where('x.deposit_id IS NULL')
            ->whereIn('x.id', $taxIds)
            ->get()->getResultArray();

        if ($rows === []) {
            return redirect()->back()->with('error', 'Baris pajak yang dipilih tidak valid atau sudah disetor.');
        }

        $types = array_unique(array_column($rows, 'tax_type_id'));
        if (count($types) > 1) {
            return redirect()->back()->with('error', 'Satu Bukti Setor Pajak (NTPN) hanya boleh untuk satu jenis pajak yang sama (misal PPN saja atau PPh 22 saja).');
        }

        $total = '0.00';
        foreach ($rows as $row) {
            $total = bcadd($total, (string) $row['tax_amount'], 2);
        }

        $this->db->transException(true)->transStart();
        $depId = (int) (new TaxDepositModel())->insert([
            'program_id'   => $pid,
            'tax_type_id'  => (int) $types[0],
            'masa_pajak'   => $masa,
            'amount'       => $total,
            'ntpn'         => $ntpn ?: null,
            'billing_code' => $bill,
            'deposit_date' => $date,
            'status'       => $ntpn !== '' ? 'deposited' : 'draft',
            'created_by'   => (int) $this->currentUser['id'],
        ]);

        // Update deposit_id di transaction_taxes (diizinkan oleh trigger MariaDB trg_taxes_guard_bu!)
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $this->db->table('transaction_taxes')->where('id', (int) $row['id'])->update([
                'deposit_id' => $depId,
                'updated_at' => $now,
            ]);
        }
        (new AuditService($this->db))->log('tax_deposits', $depId, 'record_deposit', null, [
            'amount' => $total, 'ntpn' => $ntpn, 'tax_ids' => $taxIds,
        ]);
        $this->db->transComplete();

        return redirect()->to('/pajak/setor')->with('success', 'Bukti setor pajak berhasil dicatat (' . rupiah($total) . ').');
    }

    public function updateNtpn(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('tax.deposit')) {
            return $r;
        }
        $pid = $this->programId();
        $dep = $this->db->table('tax_deposits')->where(['id' => $id, 'program_id' => $pid])->get()->getRowArray();
        if (! $dep) {
            return redirect()->back()->with('error', 'Bukti setor tidak ditemukan.');
        }
        $ntpn = trim((string) $this->request->getPost('ntpn'));
        if ($ntpn === '') {
            return redirect()->back()->with('error', 'Nomor NTPN wajib diisi.');
        }

        (new TaxDepositModel())->update($id, [
            'ntpn'         => $ntpn,
            'billing_code' => trim((string) $this->request->getPost('billing_code')) ?: $dep['billing_code'],
            'deposit_date' => trim((string) $this->request->getPost('deposit_date')) ?: ($dep['deposit_date'] ?: date('Y-m-d')),
            'status'       => 'deposited',
        ]);

        return redirect()->to('/pajak/setor')->with('success', "NTPN {$ntpn} berhasil disimpan.");
    }
}
