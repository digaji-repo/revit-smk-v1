<?php

declare(strict_types=1);

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\PayeeModel;
use App\Models\PayeeTaxProfileModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class PayeeController extends BaseController
{
    public function index(): string
    {
        $sid    = $this->schoolId();
        $q      = trim((string) $this->request->getGet('q'));
        $builder = $this->db->table('payees p')
            ->select('p.*, tp.has_npwp, tp.npwp, tp.tax_group, tp.business_type, tp.exempt_reason')
            ->join('payee_tax_profiles tp', 'tp.payee_id = p.id', 'left')
            ->where('p.school_id', $sid);

        if ($q !== '') {
            $builder->groupStart()->like('p.name', $q)->orLike('p.owner_name', $q)->orLike('tp.npwp', $q)->groupEnd();
        }

        $payees = $builder->orderBy('p.name', 'ASC')->get()->getResultArray();

        return $this->render('master/payees', [
            'title'  => 'Master Penerima / Toko',
            'payees' => $payees,
            'q'      => $q,
        ]);
    }

    public function store(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('master.write')) {
            return $r;
        }
        $sid  = $this->schoolId();
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama penerima/toko wajib diisi.');
        }

        $this->db->transStart();
        $payeeId = (new PayeeModel())->insert([
            'school_id'    => $sid,
            'name'         => $name,
            'owner_name'   => trim((string) $this->request->getPost('owner_name')) ?: null,
            'kind'         => (string) ($this->request->getPost('kind') ?: 'toko'),
            'nik'          => trim((string) $this->request->getPost('nik')) ?: null,
            'address'      => trim((string) $this->request->getPost('address')) ?: null,
            'bank_account' => trim((string) $this->request->getPost('bank_account')) ?: null,
            'note'         => trim((string) $this->request->getPost('note')) ?: null,
        ]);
        (new PayeeTaxProfileModel())->insert([
            'payee_id'      => $payeeId,
            'has_npwp'      => $this->request->getPost('has_npwp') ? 1 : 0,
            'npwp'          => trim((string) $this->request->getPost('npwp')) ?: null,
            'tax_group'     => trim((string) $this->request->getPost('tax_group')) ?: null,
            'business_type' => trim((string) $this->request->getPost('business_type')) ?: null,
            'exempt_reason' => trim((string) $this->request->getPost('exempt_reason')) ?: null,
        ]);
        $this->db->transComplete();

        return redirect()->to('/master/penerima')->with('success', "Penerima {$name} berhasil ditambahkan.");
    }

    public function update(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('master.write')) {
            return $r;
        }
        $sid = $this->schoolId();
        $row = $this->db->table('payees')->where(['id' => $id, 'school_id' => $sid])->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Penerima tidak ditemukan.');
        }

        $this->db->transStart();
        (new PayeeModel())->update($id, [
            'name'         => trim((string) $this->request->getPost('name')),
            'owner_name'   => trim((string) $this->request->getPost('owner_name')) ?: null,
            'kind'         => (string) ($this->request->getPost('kind') ?: 'toko'),
            'nik'          => trim((string) $this->request->getPost('nik')) ?: null,
            'address'      => trim((string) $this->request->getPost('address')) ?: null,
            'bank_account' => trim((string) $this->request->getPost('bank_account')) ?: null,
            'note'         => trim((string) $this->request->getPost('note')) ?: null,
        ]);
        $tp = $this->db->table('payee_tax_profiles')->where('payee_id', $id)->get()->getRowArray();
        $tpData = [
            'has_npwp'      => $this->request->getPost('has_npwp') ? 1 : 0,
            'npwp'          => trim((string) $this->request->getPost('npwp')) ?: null,
            'tax_group'     => trim((string) $this->request->getPost('tax_group')) ?: null,
            'business_type' => trim((string) $this->request->getPost('business_type')) ?: null,
            'exempt_reason' => trim((string) $this->request->getPost('exempt_reason')) ?: null,
        ];
        if ($tp) {
            (new PayeeTaxProfileModel())->update((int) $tp['id'], $tpData);
        } else {
            (new PayeeTaxProfileModel())->insert($tpData + ['payee_id' => $id]);
        }
        $this->db->transComplete();

        return redirect()->to('/master/penerima')->with('success', 'Data penerima & profil pajak diperbarui.');
    }

    /** Endpoint AJAX untuk Searchable Select di form transaksi. */
    public function searchApi(): ResponseInterface
    {
        $sid = $this->schoolId();
        $q   = trim((string) $this->request->getGet('q'));
        $b   = $this->db->table('payees p')
            ->select('p.id, p.name, p.kind, tp.has_npwp, tp.npwp, tp.tax_group')
            ->join('payee_tax_profiles tp', 'tp.payee_id = p.id', 'left')
            ->where('p.school_id', $sid);
        if ($q !== '') {
            $b->like('p.name', $q);
        }
        $rows = $b->orderBy('p.name', 'ASC')->limit(25)->get()->getResultArray();
        $out  = array_map(static fn ($r) => [
            'value'     => (string) $r['id'],
            'label'     => $r['name'],
            'sub'       => ucfirst((string) $r['kind']) . ' · ' . ((int) ($r['has_npwp'] ?? 0) ? 'Ber-NPWP' : 'Tanpa NPWP'),
            'kind'      => $r['kind'],
            'has_npwp'  => (bool) ($r['has_npwp'] ?? 0),
            'tax_group' => $r['tax_group'],
        ], $rows);

        return $this->response->setJSON($out);
    }
}
