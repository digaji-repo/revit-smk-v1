<?php

declare(strict_types=1);

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\AccountModel;
use App\Models\FundTrancheModel;
use App\Models\ProgramModel;
use App\Models\ProgramOfficialModel;
use App\Models\SchoolModel;
use CodeIgniter\HTTP\RedirectResponse;

class SchoolController extends BaseController
{
    public function index(): string
    {
        $schools = $this->userSchools;
        $program = $this->activeProgram;
        $officials = [];
        if ($program) {
            foreach ($this->db->table('program_officials')->where('program_id', (int) $program['id'])->get()->getResultArray() as $o) {
                $officials[$o['role']] = $o;
            }
        }

        return $this->render('master/schools', [
            'title'     => 'Sekolah, Program & Pejabat',
            'schools'   => $schools,
            'officials' => $officials,
        ]);
    }

    public function storeSchool(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('schools.manage')) {
            return $r;
        }
        $npsn = trim((string) $this->request->getPost('npsn'));
        $name = trim((string) $this->request->getPost('name'));
        if ($npsn === '' || $name === '') {
            return redirect()->back()->with('error', 'NPSN dan nama sekolah wajib diisi.');
        }

        $model = new SchoolModel();
        try {
            $schoolId = $model->insert([
                'npsn'           => $npsn,
                'name'           => $name,
                'address'        => trim((string) $this->request->getPost('address')),
                'kecamatan'      => trim((string) $this->request->getPost('kecamatan')),
                'kabupaten'      => trim((string) $this->request->getPost('kabupaten')) ?: '-',
                'provinsi'       => trim((string) $this->request->getPost('provinsi')) ?: '-',
                'signature_city' => trim((string) $this->request->getPost('signature_city')) ?: '-',
            ]);
            // Tautkan pembuat (admin) ke sekolah baru
            $this->db->table('school_users')->insert([
                'school_id'  => $schoolId,
                'user_id'    => (int) $this->currentUser['id'],
                'role'       => 'admin',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menambah sekolah: ' . $e->getMessage());
        }

        return redirect()->to('/master/sekolah')->with('success', "Sekolah {$name} berhasil ditambahkan.");
    }

    public function updateSchool(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('master.write')) {
            return $r;
        }
        $sid = $this->schoolId();
        (new SchoolModel())->update($sid, [
            'name'           => trim((string) $this->request->getPost('name')),
            'address'        => trim((string) $this->request->getPost('address')),
            'kecamatan'      => trim((string) $this->request->getPost('kecamatan')),
            'kabupaten'      => trim((string) $this->request->getPost('kabupaten')),
            'provinsi'       => trim((string) $this->request->getPost('provinsi')),
            'signature_city' => trim((string) $this->request->getPost('signature_city')),
        ]);

        return redirect()->to('/master/sekolah')->with('success', 'Profil sekolah berhasil diperbarui.');
    }

    public function storeProgram(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('master.write')) {
            return $r;
        }
        $sid    = $this->schoolId();
        $name   = trim((string) $this->request->getPost('name'));
        $year   = (int) $this->request->getPost('fiscal_year');
        $budget = parse_money((string) $this->request->getPost('total_budget'));
        $fmt    = trim((string) $this->request->getPost('doc_no_format')) ?: '{seq}/BK/{year}';

        if ($name === '' || $year < 2020 || bccomp($budget, '0', 2) <= 0) {
            return redirect()->back()->with('error', 'Nama program, tahun anggaran, dan pagu anggaran wajib valid.');
        }

        $this->db->transStart();
        $pid = (new ProgramModel())->insert([
            'school_id'        => $sid,
            'name'             => $name,
            'committee_name'   => trim((string) $this->request->getPost('committee_name')) ?: 'Panitia Pembangunan Satuan Pendidikan (P2SP)',
            'fiscal_year'      => $year,
            'total_budget'     => $budget,
            'funding_source'   => trim((string) $this->request->getPost('funding_source')) ?: 'Direktorat PSMP',
            'doc_no_format'    => $fmt,
            'require_approval' => $this->request->getPost('require_approval') ? 1 : 0,
            'status'           => 'active',
        ]);

        // Otomatis siapkan rekening BANK & CASH + Tahap 1 (70%) & Tahap 2 (30%)
        $accModel = new AccountModel();
        $accModel->insert(['program_id' => $pid, 'type' => 'BANK', 'name' => 'Rekening Bank Revitalisasi', 'opening_balance' => '0.00', 'opening_date' => "{$year}-01-01", 'is_active' => 1]);
        $accModel->insert(['program_id' => $pid, 'type' => 'CASH', 'name' => 'Kas Tunai Bendahara', 'opening_balance' => '0.00', 'opening_date' => "{$year}-01-01", 'is_active' => 1]);

        $t1 = bcdiv(bcmul($budget, '70', 2), '100', 2);
        $t2 = bcsub($budget, $t1, 2);
        $trModel = new FundTrancheModel();
        $trModel->insert(['program_id' => $pid, 'tranche_no' => 1, 'percentage' => '70.00', 'planned_amount' => $t1, 'received_amount' => '0.00', 'status' => 'planned']);
        $trModel->insert(['program_id' => $pid, 'tranche_no' => 2, 'percentage' => '30.00', 'planned_amount' => $t2, 'received_amount' => '0.00', 'status' => 'planned']);
        $this->db->transComplete();

        session()->set('active_program_id', (int) $pid);

        return redirect()->to('/master/sekolah')->with('success', "Program {$name} beserta rekening Bank/Kas & tahap dana 70%/30% berhasil dibuat.");
    }

    public function updateProgram(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('master.write')) {
            return $r;
        }
        $pid = $this->programId();
        (new ProgramModel())->update($pid, [
            'name'             => trim((string) $this->request->getPost('name')),
            'committee_name'   => trim((string) $this->request->getPost('committee_name')),
            'total_budget'     => parse_money((string) $this->request->getPost('total_budget')),
            'funding_source'   => trim((string) $this->request->getPost('funding_source')),
            'doc_no_format'    => trim((string) $this->request->getPost('doc_no_format')) ?: '{seq}/BK/{year}',
            'require_approval' => $this->request->getPost('require_approval') ? 1 : 0,
        ]);

        return redirect()->to('/master/sekolah')->with('success', 'Data program berhasil diperbarui.');
    }

    public function saveOfficials(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('master.write')) {
            return $r;
        }
        $pid   = $this->programId();
        $roles = ['kepala_sekolah', 'ketua_p2sp', 'bendahara', 'perencana', 'pengawas', 'pelaksana'];
        $model = new ProgramOfficialModel();

        foreach ($roles as $role) {
            $name = trim((string) $this->request->getPost("official_{$role}_name"));
            $nip  = trim((string) $this->request->getPost("official_{$role}_nip")) ?: null;
            $npwp = trim((string) $this->request->getPost("official_{$role}_npwp")) ?: null;
            if ($name === '') {
                continue;
            }
            $existing = $this->db->table('program_officials')->where(['program_id' => $pid, 'role' => $role])->get()->getRowArray();
            if ($existing) {
                $model->update((int) $existing['id'], ['name' => $name, 'nip' => $nip, 'npwp' => $npwp]);
            } else {
                $model->insert(['program_id' => $pid, 'role' => $role, 'name' => $name, 'nip' => $nip, 'npwp' => $npwp]);
            }
        }

        return redirect()->to('/master/sekolah')->with('success', 'Data pejabat penandatangan berhasil disimpan.');
    }
}
