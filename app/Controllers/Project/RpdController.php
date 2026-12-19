<?php

declare(strict_types=1);

namespace App\Controllers\Project;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;

class RpdController extends BaseController
{
    public function index(): string
    {
        $pid      = $this->programId();
        $tranches = $this->db->table('fund_tranches')->where('program_id', $pid)->orderBy('tranche_no', 'ASC')->get()->getResultArray();
        $rpds     = $this->db->table('rpd')->where('program_id', $pid)->orderBy('rpd_no', 'ASC')->get()->getResultArray();
        $rpdId    = $this->request->getGet('rpd_id') ? (int) $this->request->getGet('rpd_id') : ($rpds[0]['id'] ?? null);

        $items = [];
        $totalPlan = '0.00';
        $totalReal = '0.00';
        if ($rpdId) {
            $items = $this->db->query(
                "SELECT ri.*,
                        COALESCE((SELECT SUM(ti.line_total) FROM transaction_items ti JOIN transactions t ON t.id = ti.transaction_id WHERE ti.rpd_item_id = ri.id AND t.status = 'posted'), 0) AS realized_amount
                 FROM rpd_items ri
                 WHERE ri.rpd_id = ?
                 ORDER BY ri.sort_order ASC, ri.id ASC",
                [$rpdId]
            )->getResultArray();
            foreach ($items as $it) {
                $totalPlan = bcadd($totalPlan, (string) $it['amount'], 2);
                $totalReal = bcadd($totalReal, (string) $it['realized_amount'], 2);
            }
        }

        return $this->render('project/rpd', [
            'title'     => 'Rencana Penggunaan Dana (RPD) & Realisasi',
            'tranches'  => $tranches,
            'rpds'      => $rpds,
            'rpdId'     => $rpdId,
            'items'     => $items,
            'totalPlan' => $totalPlan,
            'totalReal' => $totalReal,
        ]);
    }

    public function storeRpd(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('rpd.write')) {
            return $r;
        }
        $pid = $this->programId();
        $now = date('Y-m-d H:i:s');
        $this->db->table('rpd')->insert([
            'program_id' => $pid,
            'rpd_no'     => (int) $this->request->getPost('rpd_no'),
            'tranche_id' => $this->request->getPost('tranche_id') ? (int) $this->request->getPost('tranche_id') : null,
            'title'      => trim((string) $this->request->getPost('title')),
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect()->to('/rpd?rpd_id=' . (int) $this->db->insertID())->with('success', 'Dokumen RPD berhasil dibuat.');
    }

    public function storeItem(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('rpd.write')) {
            return $r;
        }
        $rpdId     = (int) $this->request->getPost('rpd_id');
        $vol       = bcadd(str_replace(',', '.', trim((string) ($this->request->getPost('volume') ?: '1'))), '0', 3);
        $unitPrice = parse_money((string) $this->request->getPost('unit_price'));
        $amount    = bcadd(bcadd(bcmul($vol, $unitPrice, 6), '0.005', 6), '0', 2);
        $now       = date('Y-m-d H:i:s');

        $this->db->table('rpd_items')->insert([
            'rpd_id'      => $rpdId,
            'code'        => trim((string) $this->request->getPost('code')) ?: null,
            'description' => trim((string) $this->request->getPost('description')),
            'volume'      => $vol,
            'unit'        => trim((string) $this->request->getPost('unit')) ?: null,
            'unit_price'  => $unitPrice,
            'amount'      => $amount,
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?: 10),
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        return redirect()->to('/rpd?rpd_id=' . $rpdId)->with('success', 'Item pekerjaan RPD ditambahkan.');
    }
}
