<?php

declare(strict_types=1);

namespace App\Controllers\Tax;

use App\Controllers\BaseController;
use App\Libraries\TaxCalculator;
use App\Models\TaxRuleModel;
use App\Models\TaxTypeModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Pengaturan jenis pajak & aturan tarif bertanggal oleh Admin (BR-13, BR-15, BR-16).
 */
class TaxSettingController extends BaseController
{
    public function index(): string
    {
        $types = $this->db->table('tax_types')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $rules = $this->db->query(
            'SELECT r.*, t.code AS tax_code, t.name AS tax_name,
                    (SELECT COUNT(*) FROM transaction_taxes x WHERE x.rule_id = r.id) AS usage_count
             FROM tax_rules r
             JOIN tax_types t ON t.id = r.tax_type_id
             ORDER BY t.sort_order ASC, r.is_active DESC, r.valid_from DESC, r.priority DESC'
        )->getResultArray();

        $simResult = null;
        $simError  = null;
        $simInput  = [
            'txn_date'   => (string) ($this->request->getGet('sim_date') ?: '2026-12-01'),
            'amount'     => (string) ($this->request->getGet('sim_amount') ?: '2975000'),
            'category'   => (string) ($this->request->getGet('sim_category') ?: 'b'),
            'payee_kind' => (string) ($this->request->getGet('sim_payee_kind') ?: 'toko'),
            'has_npwp'   => $this->request->getGet('sim_npwp') !== '0',
            'tax_group'  => (string) ($this->request->getGet('sim_tax_group') ?: ''),
        ];
        if ($this->request->getGet('simulate') === '1') {
            try {
                $simResult = (new TaxCalculator($this->db))->calculate([
                    'txn_date'   => $simInput['txn_date'],
                    'amount'     => parse_money($simInput['amount']),
                    'category'   => $simInput['category'],
                    'payee_kind' => $simInput['payee_kind'] ?: null,
                    'has_npwp'   => $simInput['has_npwp'],
                    'tax_group'  => $simInput['tax_group'] ?: null,
                ]);
            } catch (\Throwable $e) {
                $simError = $e->getMessage();
            }
        }

        return $this->render('tax/settings', [
            'title'     => 'Pengaturan Aturan Pajak',
            'types'     => $types,
            'rules'     => $rules,
            'simInput'  => $simInput,
            'simResult' => $simResult,
            'simError'  => $simError,
        ]);
    }

    public function storeType(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('tax.rules.manage')) {
            return $r;
        }
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($code === '' || $name === '') {
            return redirect()->back()->with('error', 'Kode dan nama jenis pajak wajib diisi.');
        }

        try {
            (new TaxTypeModel())->insert([
                'code'          => $code,
                'name'          => $name,
                'kind'          => (string) ($this->request->getPost('kind') ?: 'withheld'),
                'deposit_group' => $code,
                'sort_order'    => (int) ($this->request->getPost('sort_order') ?: 10),
                'is_active'     => 1,
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menambah jenis pajak: ' . $e->getMessage());
        }

        return redirect()->to('/pengaturan/pajak')->with('success', "Jenis pajak {$code} berhasil ditambahkan.");
    }

    /** Buat aturan baru (atau versi baru menggantikan aturan lama per BR-13). */
    public function storeRule(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('tax.rules.manage')) {
            return $r;
        }
        $code        = strtoupper(trim((string) $this->request->getPost('code')));
        $name        = trim((string) $this->request->getPost('name'));
        $taxTypeId   = (int) $this->request->getPost('tax_type_id');
        $method      = (string) $this->request->getPost('method');
        $rate        = str_replace(',', '.', trim((string) $this->request->getPost('rate')));
        $factor      = str_replace(',', '.', trim((string) ($this->request->getPost('factor') ?: '1')));
        $minAmount   = parse_money((string) ($this->request->getPost('min_amount') ?: '0'));
        $validFrom   = (string) $this->request->getPost('valid_from');
        $priority    = (int) ($this->request->getPost('priority') ?: 100);
        $replacesId  = $this->request->getPost('replaces_rule_id') ? (int) $this->request->getPost('replaces_rule_id') : null;
        $condJsonRaw = trim((string) $this->request->getPost('conditions'));

        $decoded = json_decode($condJsonRaw ?: '{}', true);
        if (! is_array($decoded)) {
            return redirect()->back()->with('error', 'Format JSON kondisi aturan pajak tidak valid.');
        }
        if ($code === '' || $name === '' || $validFrom === '') {
            return redirect()->back()->with('error', 'Kode, nama, dan tanggal mulai berlaku wajib diisi.');
        }

        $this->db->transStart();
        if ($replacesId) {
            // BR-13: Akhiri aturan lama sehari sebelum valid_from aturan baru
            $dayBefore = date('Y-m-d', strtotime($validFrom . ' -1 day'));
            $oldRule   = $this->db->table('tax_rules')->where('id', $replacesId)->get()->getRowArray();
            if ($oldRule && $dayBefore >= $oldRule['valid_from']) {
                (new TaxRuleModel())->update($replacesId, ['valid_to' => $dayBefore]);
            }
        }

        (new TaxRuleModel())->insert([
            'tax_type_id'        => $taxTypeId,
            'code'               => $code,
            'name'               => $name,
            'conditions'         => json_encode($decoded, JSON_UNESCAPED_UNICODE),
            'method'             => $method,
            'rate'               => $rate,
            'factor'             => $factor,
            'price_includes_tax' => $method === 'extract_from_inclusive' ? 1 : 0,
            'rounding'           => 2,
            'min_amount'         => $minAmount,
            'valid_from'         => $validFrom,
            'valid_to'           => trim((string) $this->request->getPost('valid_to')) ?: null,
            'priority'           => $priority,
            'is_active'          => $this->request->getPost('is_active') ? 1 : 0,
            'needs_confirmation' => $this->request->getPost('confirmed_by') ? 0 : 1,
            'source_note'        => trim((string) $this->request->getPost('source_note')) ?: null,
            'confirmed_by'       => trim((string) $this->request->getPost('confirmed_by')) ?: null,
            'confirmed_at'       => trim((string) $this->request->getPost('confirmed_by')) ? date('Y-m-d H:i:s') : null,
        ]);
        $this->db->transComplete();

        return redirect()->to('/pengaturan/pajak')->with('success', "Aturan pajak {$code} berhasil disimpan.");
    }

    public function toggleActive(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('tax.rules.manage')) {
            return $r;
        }
        $rule = $this->db->table('tax_rules')->where('id', $id)->get()->getRowArray();
        if (! $rule) {
            return redirect()->back()->with('error', 'Aturan pajak tidak ditemukan.');
        }
        (new TaxRuleModel())->update($id, ['is_active' => (int) $rule['is_active'] ? 0 : 1]);

        return redirect()->to('/pengaturan/pajak')->with('success', 'Status aktif aturan pajak diperbarui.');
    }

    public function confirmRule(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('tax.rules.manage')) {
            return $r;
        }
        $by   = trim((string) $this->request->getPost('confirmed_by')) ?: $this->currentUser['name'];
        $note = trim((string) $this->request->getPost('source_note'));
        $rule = $this->db->table('tax_rules')->where('id', $id)->get()->getRowArray();
        if (! $rule) {
            return redirect()->back()->with('error', 'Aturan pajak tidak ditemukan.');
        }
        $update = [
            'needs_confirmation' => 0,
            'confirmed_by'       => $by,
            'confirmed_at'       => date('Y-m-d H:i:s'),
        ];
        if ($note !== '') {
            $update['source_note'] = $note;
        }
        (new TaxRuleModel())->update($id, $update);
        (new AuditService($this->db))->log('tax_rules', $id, 'confirm_rule', $rule, $update);

        return redirect()->to('/pengaturan/pajak')->with('success', "Aturan {$rule['code']} ditandai sudah dikonfirmasi oleh {$by}.");
    }
}
