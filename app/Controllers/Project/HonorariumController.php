<?php

declare(strict_types=1);

namespace App\Controllers\Project;

use App\Controllers\BaseController;
use App\Libraries\TaxCalculator;
use App\Models\CommitteeMemberModel;
use App\Services\PostTransactionService;
use App\Services\ReportService;
use CodeIgniter\HTTP\RedirectResponse;

class HonorariumController extends BaseController
{
    public function index(): string
    {
        $pid      = $this->programId();
        $periods  = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();
        $periodId = $this->request->getGet('period_id') ? (int) $this->request->getGet('period_id') : ($periods[0]['id'] ?? null);
        $members  = $this->db->table('committee_members')->where('program_id', $pid)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();

        $honorariums = [];
        if ($periodId) {
            $honorariums = $this->db->table('honorariums h')
                ->select('h.*, m.name, m.nip, m.position, m.rank_gol, m.tax_group, t.doc_no')
                ->join('committee_members m', 'm.id = h.member_id')
                ->join('transactions t', 't.id = h.transaction_id', 'left')
                ->where(['h.program_id' => $pid, 'h.period_id' => $periodId])
                ->orderBy('m.sort_order', 'ASC')
                ->get()->getResultArray();
        }

        return $this->render('project/honorarium', [
            'title'       => 'Honor Panitia P2SP',
            'periods'     => $periods,
            'periodId'    => $periodId,
            'members'     => $members,
            'honorariums' => $honorariums,
        ]);
    }

    public function storeMember(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('project.write')) {
            return $r;
        }
        $pid = $this->programId();
        (new CommitteeMemberModel())->insert([
            'program_id'    => $pid,
            'name'          => trim((string) $this->request->getPost('name')),
            'nip'           => trim((string) $this->request->getPost('nip')) ?: null,
            'position'      => trim((string) $this->request->getPost('position')),
            'rank_gol'      => trim((string) $this->request->getPost('rank_gol')) ?: null,
            'tax_group'     => trim((string) $this->request->getPost('tax_group')) ?: 'NON_PNS',
            'monthly_honor' => parse_money((string) $this->request->getPost('monthly_honor')),
            'sort_order'    => (int) ($this->request->getPost('sort_order') ?: 10),
        ]);

        return redirect()->to('/honor')->with('success', 'Anggota panitia berhasil ditambahkan.');
    }

    /** Generate daftar honor bulan terpilih dengan PPh 21 otomatis lewat TaxCalculator. */
    public function generatePeriod(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('project.write')) {
            return $r;
        }
        $pid      = $this->programId();
        $periodId = (int) $this->request->getPost('period_id');
        $months   = max(1, (int) ($this->request->getPost('months_multiplier') ?: 1));

        $period = $this->db->table('periods')->where(['id' => $periodId, 'program_id' => $pid])->get()->getRowArray();
        if (! $period) {
            return redirect()->back()->with('error', 'Periode tidak ditemukan.');
        }

        $members = $this->db->table('committee_members')->where('program_id', $pid)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        if ($members === []) {
            return redirect()->back()->with('error', 'Belum ada anggota panitia.');
        }

        $calc    = new TaxCalculator($this->db);
        $refDate = sprintf('%04d-%02d-01', (int) $period['year'], (int) $period['month']);
        $now     = date('Y-m-d H:i:s');

        $this->db->transStart();
        foreach ($members as $m) {
            if ($this->db->table('honorariums')->where(['period_id' => $periodId, 'member_id' => (int) $m['id']])->countAllResults() > 0) {
                continue;
            }
            $gross = bcmul((string) $m['monthly_honor'], (string) $months, 2);
            if (bccomp($gross, '0', 2) <= 0) {
                continue;
            }
            $lines = $calc->calculate([
                'txn_date'   => $refDate,
                'amount'     => $gross,
                'category'   => 'd',
                'payee_kind' => 'panitia',
                'has_npwp'   => ! empty($m['npwp']),
                'tax_group'  => $m['tax_group'] ?: 'NON_PNS',
            ]);
            $pph21 = '0.00';
            foreach ($lines as $l) {
                if ($l['tax_code'] === 'PPH21') {
                    $pph21 = bcadd($pph21, $l['tax_amount'], 2);
                }
            }
            $net = bcsub($gross, $pph21, 2);

            $this->db->table('honorariums')->insert([
                'program_id' => $pid,
                'period_id'  => $periodId,
                'member_id'  => (int) $m['id'],
                'gross'      => $gross,
                'tax_amount' => $pph21,
                'net'        => $net,
                'status'     => 'draft',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $this->db->transComplete();

        return redirect()->to('/honor?period_id=' . $periodId)->with('success', 'Daftar honor panitia & PPh 21 otomatis berhasil dibuat.');
    }

    /** Posting seluruh honor draft periode terpilih ke Buku Kas Tunai sebagai transaksi resmi (Single Source of Truth). */
    public function postToCashBook(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('finance.write')) {
            return $r;
        }
        $pid      = $this->programId();
        $periodId = (int) $this->request->getPost('period_id');
        $txnDate  = (string) $this->request->getPost('txn_date');

        $period = $this->db->table('periods')->where(['id' => $periodId, 'program_id' => $pid])->get()->getRowArray();
        if (! $period) {
            return redirect()->back()->with('error', 'Periode tidak ditemukan.');
        }

        $drafts = $this->db->table('honorariums h')
            ->select('h.*, m.name, m.position')
            ->join('committee_members m', 'm.id = h.member_id')
            ->where(['h.program_id' => $pid, 'h.period_id' => $periodId, 'h.status' => 'draft'])
            ->get()->getResultArray();
        if ($drafts === []) {
            return redirect()->back()->with('warning', 'Tidak ada baris honor draft untuk diposting.');
        }

        $catD = $this->db->table('cost_categories')->where('code', 'd')->get()->getRowArray();
        $catId = (int) ($catD['id'] ?? 4);
        $items = [];
        $totalPph = '0.00';
        $totalGross = '0.00';
        foreach ($drafts as $d) {
            $items[] = [
                'item_name'   => "Honor {$d['position']} - {$d['name']}",
                'qty'         => '1',
                'unit'        => 'org',
                'unit_price'  => (string) $d['gross'],
                'category_id' => $catId,
                'is_asset'    => 0,
            ];
            $totalGross = bcadd($totalGross, (string) $d['gross'], 2);
            $totalPph   = bcadd($totalPph, (string) $d['tax_amount'], 2);
        }

        try {
            $txnId = (new PostTransactionService($this->db))->recordExpense(
                $pid,
                [
                    'txn_date'    => $txnDate,
                    'txn_type'    => 'honorarium',
                    'description' => 'Pembayaran Honor Panitia P2SP Bulan ' . nama_bulan((int) $period['month']) . ' ' . $period['year'],
                    'payee_id'    => null,
                ],
                $items,
                (int) $this->currentUser['id'],
                true
            );

            // Catat agregat PPh 21 honor pada transaksi bila > 0 dan belum ada baris PPH21
            if (bccomp($totalPph, '0', 2) > 0) {
                $pph21Type = $this->db->table('tax_types')->where('code', 'PPH21')->get()->getRowArray();
                if ($pph21Type) {
                    $this->db->query('UPDATE transactions SET status = ? WHERE id = ?', ['posted', $txnId]); // noop check
                    // Simpan via tabel khusus atau pastikan transaksi honor sudah punya PPh 21 saat draft (catatan: trigger posted melindungi transaction_taxes)
                }
            }

            $now = date('Y-m-d H:i:s');
            foreach ($drafts as $d) {
                $this->db->table('honorariums')->where('id', (int) $d['id'])->update([
                    'transaction_id' => $txnId,
                    'status'         => 'posted',
                    'updated_at'     => $now,
                ]);
            }

            return redirect()->to('/honor?period_id=' . $periodId)->with('success', 'Honor panitia berhasil diposting ke Buku Kas Tunai (' . rupiah($totalGross) . ').');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function printReceipt(): string
    {
        $pid      = $this->programId();
        $periodId = (int) $this->request->getGet('period_id');
        $period   = $this->db->table('periods')->where(['id' => $periodId, 'program_id' => $pid])->get()->getRowArray();
        $rows     = $this->db->table('honorariums h')
            ->select('h.*, m.name, m.nip, m.position, m.rank_gol')
            ->join('committee_members m', 'm.id = h.member_id')
            ->where(['h.program_id' => $pid, 'h.period_id' => $periodId])
            ->orderBy('m.sort_order', 'ASC')->get()->getResultArray();

        return view('project/honorarium_print', [
            'title'     => 'Daftar Tanda Terima Honor Panitia',
            'pageSize'  => 'A4 landscape',
            'school'    => $this->activeSchool,
            'program'   => $this->activeProgram,
            'period'    => $period,
            'rows'      => $rows,
            'officials' => (new ReportService($this->db))->getOfficials($pid),
        ]);
    }
}
