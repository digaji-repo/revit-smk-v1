<?php

declare(strict_types=1);

namespace App\Controllers\Report;

use App\Controllers\BaseController;
use App\Services\ExcelExportService;
use App\Services\PdfExportService;
use App\Services\ReportService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Ekspor Pratinjau Cetak, PDF (DomPDF), dan Excel (.xlsx) untuk masing-masing buku:
 * Buku Bank, Buku Kas Tunai (BKT), Buku Kas Umum (BKU), dan Buku Pembantu Pajak.
 */
class BookExportController extends BaseController
{
    public function printBook(string $book): string
    {
        [$view, $title, $orientation, $data] = $this->resolveBook($book);

        return view($view, $data + [
            'title'    => $title,
            'pageSize' => 'A4 ' . $orientation,
            'forPdf'   => false,
        ]);
    }

    public function pdfBook(string $book): ResponseInterface
    {
        [$view, $title, $orientation, $data, $slug] = $this->resolveBook($book);
        $html = view($view, $data + [
            'title'    => $title,
            'pageSize' => 'A4 ' . $orientation,
            'forPdf'   => true,
        ]);
        $bin  = (new PdfExportService())->renderHtml($html, 'A4', $orientation);
        $name = $this->fileName($slug, $data, 'pdf');

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', "inline; filename=\"{$name}\"")
            ->setBody($bin);
    }

    public function excelBook(string $book): ResponseInterface
    {
        [, , , $data, $slug] = $this->resolveBook($book);
        $svc = new ExcelExportService();
        $bin = match ($book) {
            'bank'  => $svc->generateBankWorkbook($data),
            'bkt'   => $svc->generateCashWorkbook($data),
            'bku'   => $svc->generateBkuWorkbook($data),
            'pajak' => $svc->generateTaxWorkbook($data),
            default => throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(),
        };
        $name = $this->fileName($slug, $data, 'xlsx');

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', "attachment; filename=\"{$name}\"")
            ->setBody($bin);
    }

    private function resolveBook(string $book): array
    {
        $pid      = $this->programId();
        $periodId = $this->request->getGet('period_id') ? (int) $this->request->getGet('period_id') : null;
        $data     = (new ReportService($this->db))->getBookExportData($pid, $periodId);

        return match ($book) {
            'bank'  => ['reports/bank_print', 'Buku Bank', 'landscape', $data, 'Buku_Bank'],
            'bkt'   => ['reports/bkt_print', 'Buku Kas Tunai (BKT)', 'landscape', $data, 'Buku_Kas_Tunai_BKT'],
            'bku'   => ['reports/bku_print', 'Buku Kas Umum (BKU)', 'landscape', $data, 'Buku_Kas_Umum_BKU'],
            'pajak' => ['reports/tax_print', 'Buku Pembantu Pajak', 'landscape', $data, 'Buku_Pajak'],
            default => throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(),
        };
    }

    private function fileName(string $slug, array $data, string $ext): string
    {
        if (! empty($data['period'])) {
            return sprintf('%s_%04d_%02d.%s', $slug, (int) $data['period']['year'], (int) $data['period']['month'], $ext);
        }

        return sprintf('%s_%s.%s', $slug, (string) ($data['program']['fiscal_year'] ?? date('Y')), $ext);
    }
}
