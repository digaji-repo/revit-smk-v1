<?php

declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Ekspor Laporan Keuangan Bulanan ke Excel (.xlsx) multi-sheet:
 * COVER, BUKU BANK, BKT, LAP. KEU BULANAN, BUKU PAJAK.
 */
final class ExcelExportService
{
    public function generateMonthlyWorkbook(array $data): string
    {
        $ss = new Spreadsheet();
        $ss->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);

        $this->buildCoverSheet($ss, $data);
        $this->buildBankSheet($ss, $data);
        $this->buildCashSheet($ss, $data);
        $this->buildMonthlyReportSheet($ss, $data);
        $this->buildTaxSheet($ss, $data);

        $ss->setActiveSheetIndex(3); // Default buka LAP. KEU BULANAN

        $tmp = tempnam(sys_get_temp_dir(), 'revit_xlsx_');
        $writer = new Xlsx($ss);
        $writer->save($tmp);
        $binary = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $binary;
    }

    private function buildCoverSheet(Spreadsheet $ss, array $d): void
    {
        $ws = $ss->getActiveSheet();
        $ws->setTitle('COVER');
        $ws->mergeCells('B4:G4')->setCellValue('B4', 'LAPORAN KEUANGAN BULANAN');
        $ws->mergeCells('B5:G5')->setCellValue('B5', strtoupper((string) $d['program']['name']));
        $ws->mergeCells('B6:G6')->setCellValue('B6', 'BULAN ' . strtoupper(nama_bulan((int) $d['period']['month'])) . ' ' . $d['period']['year']);
        $ws->getStyle('B4:G6')->getFont()->setBold(true)->setSize(14);
        $ws->getStyle('B4:G6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $meta = [
            ['Nama Sekolah', $d['school']['name']],
            ['NPSN', $d['school']['npsn']],
            ['Kabupaten / Kota', $d['school']['kabupaten']],
            ['Provinsi', $d['school']['provinsi']],
            ['Sumber Dana', $d['program']['funding_source'] ?: 'Direktorat PSMP'],
            ['Pagu Anggaran', (float) $d['program']['total_budget']],
            ['Total Pengeluaran Bulan Ini', (float) $d['totalExpense']],
            ['Saldo Bank Akhir Bulan', (float) $d['bankClosing']],
            ['Saldo Kas Tunai Akhir Bulan', (float) $d['cashClosing']],
        ];
        $row = 10;
        foreach ($meta as [$k, $v]) {
            $ws->setCellValue("B{$row}", $k)->setCellValue("D{$row}", $v);
            if (is_float($v)) {
                $ws->getStyle("D{$row}")->getNumberFormat()->setFormatCode('#,##0.00');
            }
            $row++;
        }
        $ws->getColumnDimension('B')->setWidth(28);
        $ws->getColumnDimension('D')->setWidth(40);
    }

    private function buildBankSheet(Spreadsheet $ss, array $d): void
    {
        $ws = $ss->createSheet();
        $ws->setTitle('BUKU BANK');
        $this->sheetHeader($ws, 'BUKU BANK', $d, 'G');

        $headers = ['No', 'Tanggal', 'No. Bukti', 'Uraian', 'Penerimaan (Rp)', 'Pengeluaran (Rp)', 'Saldo Bank (Rp)'];
        $ws->fromArray($headers, null, 'A8');
        $this->styleHeaderRow($ws, 'A8:G8');

        $r = 9;
        $ws->fromArray(['', '', '', 'Saldo Awal Bulan', '', '', (float) $d['bankOpening']], null, "A{$r}");
        $ws->getStyle("G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $r++;

        foreach ($d['bankLedger'] as $i => $row) {
            $ws->fromArray([
                $i + 1,
                tgl_indo($row['txn_date']),
                $row['doc_no'] ?: '-',
                $row['description'],
                $row['masuk'] !== null ? (float) $row['masuk'] : null,
                $row['keluar'] !== null ? (float) $row['keluar'] : null,
                (float) $row['saldo'],
            ], null, "A{$r}");
            $ws->getStyle("E{$r}:G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $r++;
        }
        $this->styleGrid($ws, "A8:G" . ($r - 1));
        $this->autoWidths($ws, ['A' => 6, 'B' => 14, 'C' => 16, 'D' => 45, 'E' => 18, 'F' => 18, 'G' => 18]);
    }

    private function buildCashSheet(Spreadsheet $ss, array $d): void
    {
        $ws = $ss->createSheet();
        $ws->setTitle('BKT');
        $this->sheetHeader($ws, 'BUKU KAS TUNAI (BKT)', $d, 'G');

        $ws->fromArray(['No', 'Tanggal', 'No. Bukti', 'Uraian / Rincian Barang', 'Penerimaan (Rp)', 'Pengeluaran (Rp)', 'Saldo (Rp)'], null, 'A8');
        $this->styleHeaderRow($ws, 'A8:G8');

        $r = 9;
        $ws->fromArray(['', '', '', 'Saldo Awal Bulan', '', '', (float) $d['cashOpening']], null, "A{$r}");
        $ws->getStyle("G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $r++;

        foreach ($d['cashLedger'] as $i => $row) {
            $ws->fromArray([
                $i + 1,
                tgl_indo($row['txn_date']),
                $row['doc_no'] ?: '-',
                $row['description'],
                $row['masuk'] !== null ? (float) $row['masuk'] : null,
                $row['keluar'] !== null ? (float) $row['keluar'] : null,
                (float) $row['saldo'],
            ], null, "A{$r}");
            $ws->getStyle("A{$r}:G{$r}")->getFont()->setBold(true);
            $ws->getStyle("E{$r}:G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $r++;

            foreach ($d['itemsByTxn'][(int) $row['id']] ?? [] as $it) {
                $detail = sprintf('   • %s %s %s @ %s = %s', rtrim(rtrim((string) $it['qty'], '0'), '.'), $it['unit'] ?: '', $it['item_name'], rupiah($it['unit_price'], false), rupiah($it['line_total'], false));
                $ws->setCellValue("D{$r}", $detail);
                $r++;
            }
        }
        $this->styleGrid($ws, "A8:G" . ($r - 1));
        $this->autoWidths($ws, ['A' => 6, 'B' => 14, 'C' => 16, 'D' => 52, 'E' => 18, 'F' => 18, 'G' => 18]);
    }

    private function buildMonthlyReportSheet(Spreadsheet $ss, array $d): void
    {
        $ws = $ss->createSheet();
        $ws->setTitle('LAP. KEU BULANAN');
        $this->sheetHeader($ws, 'LAPORAN KEUANGAN BULANAN', $d, 'J');

        $headers = ['No', 'Tanggal', 'Uraian', 'No. Bukti', 'Penerimaan PSMP', 'Penarikan Bank', 'Upah (a)', 'Bahan (b)', 'Alat (c)', 'Operasional (d)'];
        $ws->fromArray($headers, null, 'A8');
        $this->styleHeaderRow($ws, 'A8:J8');

        $r = 9;
        foreach ($d['txns'] as $i => $t) {
            $tid   = (int) $t['id'];
            $items = $d['itemsByTxn'][$tid] ?? [];
            $psmp  = $t['txn_type'] === 'tranche_receipt' ? (float) $t['amount'] : null;
            $ca    = $t['txn_type'] === 'cash_withdrawal' ? (float) $t['amount'] : null;

            $ws->fromArray([$i + 1, tgl_indo($t['txn_date']), $t['description'], $t['doc_no'] ?: '-', $psmp, $ca, null, null, null, null], null, "A{$r}");
            $ws->getStyle("E{$r}:J{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $r++;

            foreach ($items as $it) {
                $cat = $it['cat_code'] ?? '';
                $ws->fromArray([
                    '', '', '   ' . rtrim(rtrim((string) $it['qty'], '0'), '.') . ' ' . ($it['unit'] ?: '') . ' ' . $it['item_name'], '',
                    null, null,
                    $cat === 'a' ? (float) $it['line_total'] : null,
                    $cat === 'b' ? (float) $it['line_total'] : null,
                    $cat === 'c' ? (float) $it['line_total'] : null,
                    $cat === 'd' ? (float) $it['line_total'] : null,
                ], null, "A{$r}");
                $ws->getStyle("G{$r}:J{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
                $r++;
            }
        }

        // Baris total kategori
        $ws->fromArray(['', '', 'JUMLAH PENGELUARAN PER KATEGORI', '', '', '', (float) $d['catTotals']['a'], (float) $d['catTotals']['b'], (float) $d['catTotals']['c'], (float) $d['catTotals']['d']], null, "A{$r}");
        $ws->getStyle("A{$r}:J{$r}")->getFont()->setBold(true);
        $ws->getStyle("G{$r}:J{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $this->styleGrid($ws, "A8:J{$r}");

        $r += 2;
        $ws->setCellValue("C{$r}", 'Saldo Bank Akhir Bulan')->setCellValue("E{$r}", (float) $d['bankClosing']);
        $ws->getStyle("E{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $r++;
        $ws->setCellValue("C{$r}", 'Saldo Kas Tunai Akhir Bulan')->setCellValue("E{$r}", (float) $d['cashClosing']);
        $ws->getStyle("E{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $r++;
        $ws->setCellValue("C{$r}", 'Total Pengeluaran Bulan Ini')->setCellValue("E{$r}", (float) $d['totalExpense']);
        $ws->getStyle("E{$r}")->getNumberFormat()->setFormatCode('#,##0.00');

        $this->autoWidths($ws, ['A' => 5, 'B' => 13, 'C' => 42, 'D' => 15, 'E' => 16, 'F' => 16, 'G' => 15, 'H' => 15, 'I' => 15, 'J' => 15]);
    }

    private function buildTaxSheet(Spreadsheet $ss, array $d): void
    {
        $ws = $ss->createSheet();
        $ws->setTitle('BUKU PAJAK');
        $this->sheetHeader($ws, 'BUKU PEMBANTU PAJAK', $d, 'L');

        $headers = ['No', 'No. Bukti', 'Tanggal', 'Uraian', 'Nilai Kuitansi', 'DPP', 'PPN', 'PPh 22', 'PPh 21', 'PPh 4(2)', 'PPh 23', 'Terima Toko'];
        $ws->fromArray($headers, null, 'A8');
        $this->styleHeaderRow($ws, 'A8:L8');

        $r = 9;
        foreach ($d['taxBook'] as $i => $row) {
            $ws->fromArray([
                $i + 1,
                $row['doc_no'],
                tgl_indo($row['txn_date']),
                $row['description'],
                (float) $row['gross_amount'],
                (float) $row['dpp'],
                (float) $row['PPN'],
                (float) $row['PPH22'],
                (float) $row['PPH21'],
                (float) $row['PPH4_2'],
                (float) $row['PPH23'],
                (float) $row['net_payee'],
            ], null, "A{$r}");
            $ws->getStyle("E{$r}:L{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $r++;
        }
        $this->styleGrid($ws, "A8:L" . max(8, $r - 1));
        $this->autoWidths($ws, ['A' => 5, 'B' => 15, 'C' => 13, 'D' => 40, 'E' => 15, 'F' => 15, 'G' => 14, 'H' => 14, 'I' => 13, 'J' => 14, 'K' => 13, 'L' => 15]);
    }

    private function sheetHeader($ws, string $title, array $d, string $lastCol): void
    {
        $ws->mergeCells("A1:{$lastCol}1")->setCellValue('A1', $title);
        $ws->mergeCells("A2:{$lastCol}2")->setCellValue('A2', 'BULAN: ' . strtoupper(nama_bulan((int) $d['period']['month'])) . ' ' . $d['period']['year']);
        $ws->getStyle("A1:{$lastCol}2")->getFont()->setBold(true)->setSize(12);
        $ws->getStyle("A1:{$lastCol}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $ws->setCellValue('A4', 'Nama Sekolah')->setCellValue('C4', ': ' . $d['school']['name']);
        $ws->setCellValue('A5', 'NPSN')->setCellValue('C5', ': ' . $d['school']['npsn']);
        $ws->setCellValue('A6', 'Kabupaten / Provinsi')->setCellValue('C6', ': ' . $d['school']['kabupaten'] . ' / ' . $d['school']['provinsi']);
    }

    private function styleHeaderRow($ws, string $range): void
    {
        $ws->getStyle($range)->applyFromArray([
            'font'      => ['bold' => true],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function styleGrid($ws, string $range): void
    {
        $ws->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    private function autoWidths($ws, array $widths): void
    {
        foreach ($widths as $col => $w) {
            $ws->getColumnDimension($col)->setWidth($w);
        }
    }
}
