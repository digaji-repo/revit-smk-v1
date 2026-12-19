<?php

declare(strict_types=1);

namespace App\Controllers\Report;

use App\Controllers\BaseController;
use App\Services\ExcelExportService;
use App\Services\PdfExportService;
use App\Services\ReportService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

class MonthlyReportController extends BaseController
{
    public function index(): string
    {
        $pid     = $this->programId();
        $periods = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();
        if ($periods === []) {
            return $this->render('reports/monthly', [
                'title'   => 'Laporan Keuangan Bulanan',
                'periods' => [],
                'report'  => null,
            ]);
        }

        $period = $this->resolvePeriod($periods);
        $report = (new ReportService($this->db))->getMonthlyReportData($pid, $period);

        return $this->render('reports/monthly', [
            'title'   => 'Laporan Keuangan Bulanan',
            'periods' => $periods,
            'report'  => $report,
        ]);
    }

    public function printView(): string
    {
        $pid     = $this->programId();
        $periods = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();
        $period  = $this->resolvePeriod($periods);
        $report  = (new ReportService($this->db))->getMonthlyReportData($pid, $period);

        return view('reports/monthly_print', $report + [
            'title'    => 'Laporan Keuangan Bulanan — ' . nama_bulan((int) $period['month']) . ' ' . $period['year'],
            'pageSize' => 'A4 landscape',
            'forPdf'   => false,
        ]);
    }

    public function pdf(): ResponseInterface
    {
        $pid     = $this->programId();
        $periods = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();
        $period  = $this->resolvePeriod($periods);
        $report  = (new ReportService($this->db))->getMonthlyReportData($pid, $period);

        $html = view('reports/monthly_print', $report + [
            'title'    => 'Laporan Keuangan Bulanan',
            'pageSize' => 'A4 landscape',
            'forPdf'   => true,
        ]);
        $bin  = (new PdfExportService())->renderHtml($html, 'A4', 'landscape');
        $name = sprintf('Laporan_Keuangan_%04d_%02d.pdf', (int) $period['year'], (int) $period['month']);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', "inline; filename=\"{$name}\"")
            ->setBody($bin);
    }

    public function excel(): ResponseInterface
    {
        $pid     = $this->programId();
        $periods = $this->db->table('periods')->where('program_id', $pid)->orderBy('year', 'DESC')->orderBy('month', 'DESC')->get()->getResultArray();
        $period  = $this->resolvePeriod($periods);
        $report  = (new ReportService($this->db))->getMonthlyReportData($pid, $period);
        $bin     = (new ExcelExportService())->generateMonthlyWorkbook($report);
        $name    = sprintf('Laporan_Keuangan_%04d_%02d.xlsx', (int) $period['year'], (int) $period['month']);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', "attachment; filename=\"{$name}\"")
            ->setBody($bin);
    }

    private function resolvePeriod(array $periods): array
    {
        if ($periods === []) {
            throw PageNotFoundException::forPageNotFound('Belum ada periode pada program ini.');
        }
        $reqId = $this->request->getGet('period_id') ? (int) $this->request->getGet('period_id') : (int) $periods[0]['id'];
        foreach ($periods as $p) {
            if ((int) $p['id'] === $reqId) {
                return $p;
            }
        }

        return $periods[0];
    }
}
