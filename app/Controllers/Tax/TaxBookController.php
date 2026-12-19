<?php

declare(strict_types=1);

namespace App\Controllers\Tax;

use App\Controllers\BaseController;
use App\Services\ReportService;

class TaxBookController extends BaseController
{
    public function index(): string
    {
        $pid      = $this->programId();
        $periods  = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();
        $periodId = $this->request->getGet('period_id') ? (int) $this->request->getGet('period_id') : null;

        $rows = (new ReportService($this->db))->getTaxBookRows($pid, $periodId);
        $totals = ['gross' => '0.00', 'dpp' => '0.00', 'PPN' => '0.00', 'PPH22' => '0.00', 'PPH21' => '0.00', 'PPH4_2' => '0.00', 'PPH23' => '0.00', 'total_tax' => '0.00', 'net_payee' => '0.00'];
        foreach ($rows as $r) {
            $totals['gross']     = bcadd($totals['gross'], $r['gross_amount'], 2);
            $totals['dpp']       = bcadd($totals['dpp'], $r['dpp'], 2);
            $totals['PPN']       = bcadd($totals['PPN'], $r['PPN'], 2);
            $totals['PPH22']     = bcadd($totals['PPH22'], $r['PPH22'], 2);
            $totals['PPH21']     = bcadd($totals['PPH21'], $r['PPH21'], 2);
            $totals['PPH4_2']    = bcadd($totals['PPH4_2'], $r['PPH4_2'], 2);
            $totals['PPH23']     = bcadd($totals['PPH23'], $r['PPH23'], 2);
            $totals['total_tax'] = bcadd($totals['total_tax'], $r['total_tax'], 2);
            $totals['net_payee'] = bcadd($totals['net_payee'], $r['net_payee'], 2);
        }

        // Rekap per jenis dari view v_tax_summary
        $summarySql  = 'SELECT tax_code, tax_name, SUM(total_base) AS total_base, SUM(total_tax) AS total_tax, SUM(not_deposited) AS not_deposited FROM v_tax_summary WHERE program_id = ?';
        $summaryBind = [$pid];
        if ($periodId) {
            $pRow = $this->db->table('periods')->where('id', $periodId)->get()->getRowArray();
            if ($pRow) {
                $summarySql .= ' AND year = ? AND month = ?';
                $summaryBind[] = (int) $pRow['year'];
                $summaryBind[] = (int) $pRow['month'];
            }
        }
        $summarySql .= ' GROUP BY tax_code, tax_name';
        $summary = $this->db->query($summarySql, $summaryBind)->getResultArray();

        return $this->render('tax/book', [
            'title'    => 'Buku Pembantu Pajak',
            'periods'  => $periods,
            'periodId' => $periodId,
            'rows'     => $rows,
            'totals'   => $totals,
            'summary'  => $summary,
        ]);
    }
}
