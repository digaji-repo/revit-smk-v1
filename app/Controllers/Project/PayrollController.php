<?php

declare(strict_types=1);

namespace App\Controllers\Project;

use App\Controllers\BaseController;
use App\Models\WorkerModel;
use App\Services\PostTransactionService;
use CodeIgniter\HTTP\RedirectResponse;

class PayrollController extends BaseController
{
    public function index(): string
    {
        $pid     = $this->programId();
        $workers = $this->db->table('workers')->where('program_id', $pid)->orderBy('role_code', 'ASC')->orderBy('name', 'ASC')->get()->getResultArray();
        $weeks   = $this->db->table('work_weeks')->where('program_id', $pid)->orderBy('week_no', 'DESC')->get()->getResultArray();
        $weekId  = $this->request->getGet('week_id') ? (int) $this->request->getGet('week_id') : ($weeks[0]['id'] ?? null);

        $selectedWeek = null;
        foreach ($weeks as $w) {
            if ((int) $w['id'] === (int) $weekId) {
                $selectedWeek = $w;
                break;
            }
        }

        $payrollLines = [];
        if ($selectedWeek) {
            $payrollLines = $this->db->table('payroll_lines pl')
                ->select('pl.*, w.name, w.role_code, w.daily_rate, w.residence, t.doc_no')
                ->join('workers w', 'w.id = pl.worker_id')
                ->join('transactions t', 't.id = pl.transaction_id', 'left')
                ->where('pl.work_week_id', (int) $selectedWeek['id'])
                ->orderBy('w.role_code', 'ASC')->orderBy('w.name', 'ASC')
                ->get()->getResultArray();
        }

        return $this->render('project/payroll', [
            'title'        => 'Upah & Absensi Tukang',
            'workers'      => $workers,
            'weeks'        => $weeks,
            'selectedWeek' => $selectedWeek,
            'payrollLines' => $payrollLines,
        ]);
    }

    public function storeWorker(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('project.write')) {
            return $r;
        }
        (new WorkerModel())->insert([
            'program_id' => $this->programId(),
            'name'       => trim((string) $this->request->getPost('name')),
            'gender'     => (string) ($this->request->getPost('gender') ?: 'L'),
            'residence'  => (string) ($this->request->getPost('residence') ?: 'dalam_desa'),
            'role_code'  => (string) ($this->request->getPost('role_code') ?: 'T'),
            'daily_rate' => parse_money((string) $this->request->getPost('daily_rate')),
            'nik'        => trim((string) $this->request->getPost('nik')) ?: null,
        ]);

        return redirect()->to('/upah')->with('success', 'Data pekerja/tukang berhasil ditambahkan.');
    }

    public function storeWeek(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('project.write')) {
            return $r;
        }
        $pid = $this->programId();
        $now = date('Y-m-d H:i:s');
        $this->db->table('work_weeks')->insert([
            'program_id'   => $pid,
            'week_no'      => (int) $this->request->getPost('week_no'),
            'start_date'   => (string) $this->request->getPost('start_date'),
            'end_date'     => (string) $this->request->getPost('end_date'),
            'work_package' => trim((string) $this->request->getPost('work_package')) ?: null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $wid = (int) $this->db->insertID();

        return redirect()->to('/upah?week_id=' . $wid)->with('success', 'Minggu kerja berhasil dibuat.');
    }

    public function savePayroll(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('project.write')) {
            return $r;
        }
        $pid    = $this->programId();
        $weekId = (int) $this->request->getPost('work_week_id');
        $hoks   = (array) $this->request->getPost('hok');
        $now    = date('Y-m-d H:i:s');

        $week = $this->db->table('work_weeks')->where(['id' => $weekId, 'program_id' => $pid])->get()->getRowArray();
        if (! $week) {
            return redirect()->back()->with('error', 'Minggu kerja tidak ditemukan.');
        }

        $this->db->transStart();
        foreach ($hoks as $workerId => $hokVal) {
            $hok = bcadd(str_replace(',', '.', trim((string) $hokVal) ?: '0'), '0', 1);
            if (bccomp($hok, '0', 1) <= 0) {
                continue;
            }
            $w = $this->db->table('workers')->where(['id' => (int) $workerId, 'program_id' => $pid])->get()->getRowArray();
            if (! $w) {
                continue;
            }
            $gross = bcmul($hok, (string) $w['daily_rate'], 2);
            $existing = $this->db->table('payroll_lines')->where(['work_week_id' => $weekId, 'worker_id' => (int) $workerId])->get()->getRowArray();
            if ($existing) {
                if (! empty($existing['transaction_id'])) {
                    continue;
                }
                $this->db->table('payroll_lines')->where('id', (int) $existing['id'])->update([
                    'total_hok' => $hok, 'gross' => $gross, 'updated_at' => $now,
                ]);
            } else {
                $this->db->table('payroll_lines')->insert([
                    'work_week_id' => $weekId, 'worker_id' => (int) $workerId, 'total_hok' => $hok,
                    'gross' => $gross, 'tax_amount' => '0.00', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        $this->db->transComplete();

        return redirect()->to('/upah?week_id=' . $weekId)->with('success', 'Rekap HOK & upah mingguan tersimpan.');
    }

    public function postWeekToCashBook(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('finance.write')) {
            return $r;
        }
        $pid     = $this->programId();
        $weekId  = (int) $this->request->getPost('work_week_id');
        $txnDate = (string) $this->request->getPost('txn_date');

        $week = $this->db->table('work_weeks')->where(['id' => $weekId, 'program_id' => $pid])->get()->getRowArray();
        if (! $week) {
            return redirect()->back()->with('error', 'Minggu kerja tidak ditemukan.');
        }

        $lines = $this->db->table('payroll_lines pl')
            ->select('pl.*, w.role_code, w.daily_rate')
            ->join('workers w', 'w.id = pl.worker_id')
            ->where('pl.work_week_id', $weekId)
            ->where('pl.transaction_id IS NULL')
            ->get()->getResultArray();
        if ($lines === []) {
            return redirect()->back()->with('warning', 'Tidak ada baris upah yang belum diposting.');
        }

        $catA = $this->db->table('cost_categories')->where('code', 'a')->get()->getRowArray();
        $catId = (int) ($catA['id'] ?? 1);
        $roleNames = ['M' => 'Mandor', 'T' => 'Tukang', 'P' => 'Pekerja'];
        $grouped = [];
        foreach ($lines as $l) {
            $key = $l['role_code'] . '|' . $l['daily_rate'];
            if (! isset($grouped[$key])) {
                $grouped[$key] = ['name' => $roleNames[$l['role_code']] ?? 'Pekerja', 'hok' => '0.0', 'rate' => (string) $l['daily_rate']];
            }
            $grouped[$key]['hok'] = bcadd($grouped[$key]['hok'], (string) $l['total_hok'], 1);
        }

        $items = [];
        foreach ($grouped as $g) {
            $items[] = [
                'item_name'   => $g['name'],
                'qty'         => $g['hok'],
                'unit'        => 'HOK',
                'unit_price'  => $g['rate'],
                'category_id' => $catId,
                'is_asset'    => 0,
            ];
        }

        try {
            $txnId = (new PostTransactionService($this->db))->recordExpense(
                $pid,
                [
                    'txn_date'    => $txnDate,
                    'txn_type'    => 'payroll',
                    'description' => 'Pembayaran Upah Tenaga Kerja Minggu ' . $week['week_no'],
                    'payee_id'    => null,
                ],
                $items,
                (int) $this->currentUser['id'],
                true
            );
            $now = date('Y-m-d H:i:s');
            foreach ($lines as $l) {
                $this->db->table('payroll_lines')->where('id', (int) $l['id'])->update(['transaction_id' => $txnId, 'updated_at' => $now]);
            }

            return redirect()->to('/upah?week_id=' . $weekId)->with('success', 'Upah tenaga kerja Minggu ' . $week['week_no'] . ' berhasil diposting ke BKT.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
