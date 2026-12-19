<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\PeriodModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\RedirectResponse;

class PeriodController extends BaseController
{
    public function index(): string
    {
        $pid     = $this->programId();
        $periods = $this->db->query(
            "SELECT p.*, u.name AS closed_by_name,
                    (SELECT COUNT(*) FROM transactions t WHERE t.period_id = p.id AND t.status = 'posted') AS posted_count,
                    (SELECT COUNT(*) FROM transactions t WHERE t.period_id = p.id AND t.status = 'draft') AS draft_count
             FROM periods p
             LEFT JOIN users u ON u.id = p.closed_by
             WHERE p.program_id = ?
             ORDER BY p.year DESC, p.month DESC",
            [$pid]
        )->getResultArray();

        return $this->render('periods/index', [
            'title'   => 'Periode & Kunci Bulan',
            'periods' => $periods,
        ]);
    }

    public function store(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('period.manage')) {
            return $r;
        }
        $pid   = $this->programId();
        $year  = (int) $this->request->getPost('year');
        $month = (int) $this->request->getPost('month');
        if ($year < 2020 || $month < 1 || $month > 12) {
            return redirect()->back()->with('error', 'Tahun dan bulan periode tidak valid.');
        }
        if ($this->db->table('periods')->where(['program_id' => $pid, 'year' => $year, 'month' => $month])->countAllResults() > 0) {
            return redirect()->back()->with('warning', 'Periode bulan tersebut sudah ada.');
        }

        (new PeriodModel())->insert(['program_id' => $pid, 'year' => $year, 'month' => $month, 'status' => 'open']);

        return redirect()->to('/periode')->with('success', 'Periode ' . nama_bulan($month) . " {$year} berhasil dibuka.");
    }

    public function close(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('period.close')) {
            return $r;
        }
        $pid    = $this->programId();
        $period = $this->db->table('periods')->where(['id' => $id, 'program_id' => $pid])->get()->getRowArray();
        if (! $period) {
            return redirect()->back()->with('error', 'Periode tidak ditemukan.');
        }
        $drafts = $this->db->table('transactions')->where(['period_id' => $id, 'status' => 'draft'])->countAllResults();
        if ($drafts > 0 && ! $this->request->getPost('force_close')) {
            return redirect()->back()->with('warning', "Masih ada {$drafts} transaksi draft di periode ini. Posting atau hapus draft sebelum menutup bulan.");
        }

        (new PeriodModel())->update($id, [
            'status'    => 'closed',
            'closed_by' => (int) $this->currentUser['id'],
            'closed_at' => date('Y-m-d H:i:s'),
        ]);
        (new AuditService($this->db))->log('periods', $id, 'close_period', $period, ['status' => 'closed']);

        return redirect()->to('/periode')->with('success', 'Periode berhasil dikunci. Transaksi di bulan ini tidak dapat diubah lagi.');
    }

    public function reopen(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('period.reopen')) {
            return $r;
        }
        $pid    = $this->programId();
        $reason = trim((string) $this->request->getPost('reopen_reason'));
        if (strlen($reason) < 5) {
            return redirect()->back()->with('error', 'Alasan pembukaan kembali periode wajib diisi (minimal 5 karakter).');
        }
        $period = $this->db->table('periods')->where(['id' => $id, 'program_id' => $pid])->get()->getRowArray();
        if (! $period) {
            return redirect()->back()->with('error', 'Periode tidak ditemukan.');
        }

        (new PeriodModel())->update($id, [
            'status'        => 'open',
            'reopen_reason' => $reason,
        ]);
        (new AuditService($this->db))->log('periods', $id, 'reopen_period', $period, ['status' => 'open', 'reopen_reason' => $reason]);

        return redirect()->to('/periode')->with('success', 'Periode dibuka kembali oleh Admin. Alasan telah dicatat di Jejak Audit.');
    }
}
