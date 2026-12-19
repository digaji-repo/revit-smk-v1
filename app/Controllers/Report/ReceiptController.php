<?php

declare(strict_types=1);

namespace App\Controllers\Report;

use App\Controllers\BaseController;
use App\Services\PdfExportService;
use App\Services\ReportService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

class ReceiptController extends BaseController
{
    public function index(): string
    {
        $pid      = $this->programId();
        $periods  = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();
        $periodId = $this->request->getGet('period_id') ? (int) $this->request->getGet('period_id') : null;

        $b = $this->db->table('transactions t')
            ->select('t.id, t.txn_date, t.doc_no, t.description, t.amount, p.name AS payee_name, tp.npwp')
            ->join('payees p', 'p.id = t.payee_id', 'left')
            ->join('payee_tax_profiles tp', 'tp.payee_id = p.id', 'left')
            ->where(['t.program_id' => $pid, 't.status' => 'posted', 't.direction' => 'OUT'])
            ->whereIn('t.txn_type', ['expense', 'payroll', 'honorarium']);
        if ($periodId) {
            $b->where('t.period_id', $periodId);
        }
        $rows = $b->orderBy('t.txn_date', 'ASC')->orderBy('t.seq_no', 'ASC')->get()->getResultArray();

        return $this->render('reports/receipts_index', [
            'title'    => 'Daftar Kuitansi',
            'periods'  => $periods,
            'periodId' => $periodId,
            'rows'     => $rows,
        ]);
    }

    public function show(int $id): string
    {
        return view('reports/receipt_print', $this->loadReceiptData($id) + ['forPdf' => false]);
    }

    public function pdf(int $id): ResponseInterface
    {
        $data = $this->loadReceiptData($id) + ['forPdf' => true];
        $html = view('reports/receipt_print', $data);
        $bin  = (new PdfExportService())->renderHtml($html, 'A4', 'portrait');
        $safe = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($data['txn']['doc_no'] ?: $id));

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', "inline; filename=\"Kuitansi_{$safe}.pdf\"")
            ->setBody($bin);
    }

    private function loadReceiptData(int $id): array
    {
        $pid = $this->programId();
        $txn = $this->db->table('transactions t')
            ->select('t.*, p.name AS payee_name, p.owner_name, p.nik AS payee_nik, p.address AS payee_address, tp.npwp AS payee_npwp')
            ->join('payees p', 'p.id = t.payee_id', 'left')
            ->join('payee_tax_profiles tp', 'tp.payee_id = p.id', 'left')
            ->where(['t.id' => $id, 't.program_id' => $pid, 't.status' => 'posted'])
            ->get()->getRowArray();

        if (! $txn) {
            throw PageNotFoundException::forPageNotFound('Kuitansi tidak ditemukan.');
        }

        $items = $this->db->table('transaction_items')->where('transaction_id', $id)->orderBy('line_no', 'ASC')->get()->getResultArray();
        $taxes = $this->db->table('transaction_taxes x')
            ->select('x.*, tt.code AS tax_code, tt.name AS tax_name')
            ->join('tax_types tt', 'tt.id = x.tax_type_id')
            ->where('x.transaction_id', $id)->get()->getResultArray();

        $totalTax = '0.00';
        foreach ($taxes as $tx) {
            $totalTax = bcadd($totalTax, (string) $tx['tax_amount'], 2);
        }

        return [
            'title'     => 'Kuitansi ' . ($txn['doc_no'] ?: '#' . $id),
            'pageSize'  => 'A4 portrait',
            'school'    => $this->activeSchool,
            'program'   => $this->activeProgram,
            'officials' => (new ReportService($this->db))->getOfficials($pid),
            'txn'       => $txn,
            'items'     => $items,
            'taxes'     => $taxes,
            'totalTax'  => $totalTax,
            'netPayee'  => bcsub((string) $txn['amount'], $totalTax, 2),
        ];
    }
}
