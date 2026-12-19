<?php

declare(strict_types=1);

namespace App\Controllers\Project;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RedirectResponse;

class ManagementBudgetController extends BaseController
{
    public function index(): string
    {
        $pid      = $this->programId();
        $sections = $this->db->table('management_budget_sections')->where('program_id', $pid)->orderBy('id', 'ASC')->get()->getResultArray();
        $lines    = $this->db->query('SELECT * FROM v_management_budget WHERE program_id = ? ORDER BY section, code', [$pid])->getResultArray();

        $bySection = [];
        foreach ($lines as $l) {
            $bySection[$l['section']][] = $l;
        }

        // Hitung realisasi operasional (kategori d) sebagai pembanding total pagu manajemen
        $opRealized = (string) ($this->db->query(
            "SELECT COALESCE(SUM(total), 0) s FROM v_monthly_cost WHERE program_id = ? AND category_code = 'd'",
            [$pid]
        )->getRow()->s ?? '0');

        $totalCeiling = '0.00';
        foreach ($sections as $s) {
            $totalCeiling = bcadd($totalCeiling, (string) $s['total_amount'], 2);
        }

        return $this->render('project/management_budget', [
            'title'        => 'Pembiayaan Manajemen (Bobot & Pagu)',
            'sections'     => $sections,
            'bySection'    => $bySection,
            'opRealized'   => $opRealized,
            'totalCeiling' => $totalCeiling,
        ]);
    }

    public function updateSection(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('master.write')) {
            return $r;
        }
        $pid = $this->programId();
        $sec = $this->db->table('management_budget_sections')->where(['id' => $id, 'program_id' => $pid])->get()->getRowArray();
        if (! $sec) {
            return redirect()->back()->with('error', 'Seksi biaya manajemen tidak ditemukan.');
        }

        $this->db->table('management_budget_sections')->where('id', $id)->update([
            'total_amount' => parse_money((string) $this->request->getPost('total_amount')),
            'note'         => trim((string) $this->request->getPost('note')) ?: null,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/biaya-manajemen')->with('success', 'Pagu seksi ' . ucfirst($sec['section']) . ' berhasil diperbarui.');
    }
}
