<?php

declare(strict_types=1);

namespace App\Controllers\Project;

use App\Controllers\BaseController;
use App\Models\AssetModel;
use CodeIgniter\HTTP\RedirectResponse;

class AssetController extends BaseController
{
    public function index(): string
    {
        $pid    = $this->programId();
        $assets = $this->db->table('assets a')
            ->select('a.*, t.doc_no')
            ->join('transaction_items ti', 'ti.id = a.transaction_item_id', 'left')
            ->join('transactions t', 't.id = ti.transaction_id', 'left')
            ->where('a.program_id', $pid)
            ->orderBy('a.acquired_date', 'ASC')->orderBy('a.id', 'ASC')
            ->get()->getResultArray();

        $totalValue = '0.00';
        foreach ($assets as $a) {
            $totalValue = bcadd($totalValue, (string) $a['acquisition_value'], 2);
        }

        // Hitung rincian transaksi bertanda is_asset=1 yang belum masuk tabel assets
        $pendingSync = (int) $this->db->query(
            "SELECT COUNT(*) c FROM transaction_items ti
             JOIN transactions t ON t.id = ti.transaction_id
             LEFT JOIN assets a ON a.transaction_item_id = ti.id
             WHERE t.program_id = ? AND t.status = 'posted' AND ti.is_asset = 1 AND a.id IS NULL",
            [$pid]
        )->getRow()->c;

        return $this->render('project/assets', [
            'title'       => 'Buku Inventaris & BAST',
            'assets'      => $assets,
            'totalValue'  => $totalValue,
            'pendingSync' => $pendingSync,
        ]);
    }

    public function syncFromTransactions(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('project.write')) {
            return $r;
        }
        $pid  = $this->programId();
        $rows = $this->db->query(
            "SELECT ti.*, t.txn_date FROM transaction_items ti
             JOIN transactions t ON t.id = ti.transaction_id
             LEFT JOIN assets a ON a.transaction_item_id = ti.id
             WHERE t.program_id = ? AND t.status = 'posted' AND ti.is_asset = 1 AND a.id IS NULL",
            [$pid]
        )->getResultArray();

        $model = new AssetModel();
        foreach ($rows as $r) {
            $model->insert([
                'program_id'          => $pid,
                'acquired_date'       => $r['txn_date'],
                'name'                => $r['item_name'],
                'qty'                 => $r['qty'],
                'unit'                => $r['unit'],
                'unit_price'          => $r['unit_price'],
                'acquisition_value'   => $r['line_total'],
                'condition'           => 'Baik',
                'transaction_item_id' => (int) $r['id'],
            ]);
        }

        return redirect()->to('/inventaris')->with('success', count($rows) . ' barang aset dari transaksi BKT berhasil disinkronkan ke Buku Inventaris.');
    }

    public function update(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('project.write')) {
            return $r;
        }
        $pid = $this->programId();
        $row = $this->db->table('assets')->where(['id' => $id, 'program_id' => $pid])->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Data inventaris tidak ditemukan.');
        }
        (new AssetModel())->update($id, [
            'bast_no'   => trim((string) $this->request->getPost('bast_no')) ?: null,
            'brand'     => trim((string) $this->request->getPost('brand')) ?: null,
            'spec'      => trim((string) $this->request->getPost('spec')) ?: null,
            'condition' => (string) ($this->request->getPost('condition') ?: 'Baik'),
        ]);

        return redirect()->to('/inventaris')->with('success', 'Data BAST & spesifikasi inventaris diperbarui.');
    }
}
