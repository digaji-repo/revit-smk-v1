<?php

declare(strict_types=1);

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\AccountModel;
use CodeIgniter\HTTP\RedirectResponse;

class AccountController extends BaseController
{
    public function index(): string
    {
        $pid      = $this->programId();
        $accounts = $this->db->table('accounts')->where('program_id', $pid)->orderBy('type', 'ASC')->get()->getResultArray();
        $tranches = $this->db->table('fund_tranches')->where('program_id', $pid)->orderBy('tranche_no', 'ASC')->get()->getResultArray();

        return $this->render('master/accounts', [
            'title'    => 'Rekening & Tahap Pencairan',
            'accounts' => $accounts,
            'tranches' => $tranches,
        ]);
    }

    public function updateAccount(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('master.write')) {
            return $r;
        }
        $pid = $this->programId();
        $acc = $this->db->table('accounts')->where(['id' => $id, 'program_id' => $pid])->get()->getRowArray();
        if (! $acc) {
            return redirect()->back()->with('error', 'Rekening tidak ditemukan.');
        }

        (new AccountModel())->update($id, [
            'name'       => trim((string) $this->request->getPost('name')),
            'bank_name'  => trim((string) $this->request->getPost('bank_name')) ?: null,
            'account_no' => trim((string) $this->request->getPost('account_no')) ?: null,
        ]);

        return redirect()->to('/master/rekening')->with('success', 'Informasi rekening diperbarui.');
    }
}
