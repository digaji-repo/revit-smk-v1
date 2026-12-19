<?php

declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Ekspor Excel (.xlsx) untuk Laporan Bulanan (6 sheet) maupun buku individual:
 * BUKU BANK, BKT, BKU, dan BUKU PAJAK.
 */
final class ExcelExportService
{
    public function generateMonthlyWorkbook(array $data): string
    {
        $ss = $this->newSpreadsheet();
        $this->buildCoverSheet($ss, $data);
        $this->buildBankSheet($ss->createSheet(), $data);
        $this->buildCashSheet($ss->createSheet(), $data);
        $this->buildBkuSheet($ss->createSheet(), $data);
        $this->buildMonthlyReportSheet($ss->createSheet(), $data);
        $this->buildTaxSheet($ss->createSheet(), $data);
        $ss->setActiveSheetIndex(4); // Default buka LAP. KEU BULANAN

        return $this->toBinary($ss);
    }

    public function generateBankWorkbook(array $data): string
    {
        $ss = $this->newSpreadsheet();
        $this->buildBankSheet($ss->getActiveSheet(), $data);

        return $this->toBinary($ss);
    }

    public function generateCashWorkbook(array $data): string
    {
        $ss = $this->newSpreadsheet();
        $this->buildCashSheet($ss->getActiveSheet(), $data);

        return $this->toBinary($ss);
    }

    public function generateBkuWorkbook(array $data): string
    {
        $ss = $this->newSpreadsheet();
        $this->buildBkuSheet($ss->getActiveSheet(), $data);

        return $this->toBinary($ss);
    }

    public function generateTaxWorkbook(array $data): string
    {
        $ss = $this->newSpreadsheet();
        $this->buildTaxSheet($ss->getActiveSheet(), $data);

        return $this->toBinary($ss);
    }

    private function newSpreadsheet(): Spreadsheet
    {
        $ss = new Spreadsheet();
        $ss->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);

        return $ss;
    }

    private function toBinary(Spreadsheet $ss): string
    {
        $tmp    = tempnam(sys_get_temp_dir(), 'revit_xlsx_');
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
        $ws->mergeCells('B6:G6')->setCellValue('B6', $this->periodTitle($d));
        $ws->getStyle('B4:G6')->getFont()->setBold(true)->setSize(14);
        $ws->getStyle('B4:G6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $meta = [
            ['Nama Sekolah', $d['school']['name']],
            ['NPSN', $d['school']['npsn']],
            ['Kabupaten / Kota', $d['school']['kabupaten']],
            ['Provinsi', $d['school']['provinsi']],
            ['Sumber Dana', $d['program']['funding_source'] ?: 'Direktorat PSMP'],
            ['Pagu Anggaran', (float) $d['program']['total_budget']],
            ['Total Pengeluaran', (float) $d['totalExpense']],
            ['Saldo Bank Akhir', (float) $d['bankClosing']],
            ['Saldo Kas Tunai Akhir', (float) $d['cashClosing']],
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

    private function buildBankSheet($ws, array $d): void
    {
        $ws->setTitle('BUKU BANK');
        $this->sheetHeader($ws, 'BUKU BANK', $d, 'G');

        $headers = ['No', 'Tanggal', 'No. Bukti', 'Uraian', 'Penerimaan (Rp)', 'Pengeluaran (Rp)', 'Saldo Bank (Rp)'];
        $ws->fromArray($headers, null, 'A8');
        $this->styleHeaderRow($ws, 'A8:G8');

        $r = 9;
        $ws->fromArray(['', '', '', 'Saldo Awal', '', '', (float) $d['bankOpening']], null, "A{$r}");
        $ws->getStyle("G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $r++;

        $sumIn  = '0.00';
        $sumOut = '0.00';
        foreach ($d['bankLedger'] as $i => $row) {
            if ($row['masuk'] !== null) $sumIn = bcadd($sumIn, (string) $row['masuk'], 2);
            if ($row['keluar'] !== null) $sumOut = bcadd($sumOut, (string) $row['keluar'], 2);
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

        $ws->fromArray(['', '', '', 'JUMLAH / SALDO AKHIR', (float) $sumIn, (float) $sumOut, (float) $d['bankClosing']], null, "A{$r}");
        $ws->getStyle("A{$r}:G{$r}")->getFont()->setBold(true);
        $ws->getStyle("E{$r}:G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $this->styleGrid($ws, "A8:G{$r}");
        $this->appendSignatures($ws, $r + 2, $d, ['B', 'D', 'F']);
        $this->autoWidths($ws, ['A' => 6, 'B' => 14, 'C' => 16, 'D' => 46, 'E' => 18, 'F' => 18, 'G' => 18]);
    }

    private function buildCashSheet($ws, array $d): void
    {
        $ws->setTitle('BKT');
        $this->sheetHeader($ws, 'BUKU KAS TUNAI (BKT)', $d, 'G');

        $ws->fromArray(['No', 'Tanggal', 'No. Bukti', 'Uraian / Rincian Barang', 'Penerimaan (Rp)', 'Pengeluaran (Rp)', 'Saldo (Rp)'], null, 'A8');
        $this->styleHeaderRow($ws, 'A8:G8');

        $r = 9;
        $ws->fromArray(['', '', '', 'Saldo Awal', '', '', (float) $d['cashOpening']], null, "A{$r}");
        $ws->getStyle("G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $r++;

        $sumIn  = '0.00';
        $sumOut = '0.00';
        foreach ($d['cashLedger'] as $i => $row) {
            if ($row['masuk'] !== null) $sumIn = bcadd($sumIn, (string) $row['masuk'], 2);
            if ($row['keluar'] !== null) $sumOut = bcadd($sumOut, (string) $row['keluar'], 2);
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

        $ws->fromArray(['', '', '', 'JUMLAH / SALDO AKHIR', (float) $sumIn, (float) $sumOut, (float) $d['cashClosing']], null, "A{$r}");
        $ws->getStyle("A{$r}:G{$r}")->getFont()->setBold(true);
        $ws->getStyle("E{$r}:G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $this->styleGrid($ws, "A8:G{$r}");
        $this->appendSignatures($ws, $r + 2, $d, ['B', 'D', 'F']);
        $this->autoWidths($ws, ['A' => 6, 'B' => 14, 'C' => 16, 'D' => 54, 'E' => 18, 'F' => 18, 'G' => 18]);
    }

    private function buildBkuSheet($ws, array $d): void
    {
        $ws->setTitle('BKU');
        $this->sheetHeader($ws, 'BUKU KAS UMUM (BKU)', $d, 'G');

        $ws->fromArray(['No', 'Tanggal', 'No. Bukti', 'Jenis', 'Uraian', 'Penerimaan (Rp)', 'Pengeluaran (Rp)'], null, 'A8');
        $this->styleHeaderRow($ws, 'A8:G8');

        $r      = 9;
        $sumIn  = '0.00';
        $sumOut = '0.00';
        foreach ($d['bkuRows'] ?? [] as $i => $row) {
            $isIn = $row['direction'] === 'IN';
            if ($isIn) $sumIn = bcadd($sumIn, (string) $row['amount'], 2);
            else $sumOut = bcadd($sumOut, (string) $row['amount'], 2);
            $jenis = ! empty($row['cat_code']) ? ($row['cat_code'] . ' - ' . $row['cat_name']) : $row['txn_type'];
            $ws->fromArray([
                $i + 1,
                tgl_indo($row['txn_date']),
                $row['doc_no'] ?: '-',
                $jenis,
                $row['description'],
                $isIn ? (float) $row['amount'] : null,
                ! $isIn ? (float) $row['amount'] : null,
            ], null, "A{$r}");
            $ws->getStyle("F{$r}:G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $r++;
        }

        $ws->fromArray(['', '', '', '', 'TOTAL MUTASI', (float) $sumIn, (float) $sumOut], null, "A{$r}");
        $ws->getStyle("A{$r}:G{$r}")->getFont()->setBold(true);
        $ws->getStyle("F{$r}:G{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $this->styleGrid($ws, "A8:G{$r}");

        // Berita Acara Penutupan Kas
        $r += 2;
        $ws->setCellValue("B{$r}", 'REKONSILIASI POSISI PENUTUPAN KAS')->getStyle("B{$r}")->getFont()->setBold(true);
        $r++;
        $rekon = [
            ['Saldo Buku Kas Umum (Bank + Tunai)', (float) $d['bkuClosing']],
            ['Saldo Kas Tunai (BKT)', (float) $d['cashClosing']],
            ['Saldo Bank', (float) $d['bankClosing']],
            ['Selisih', 0.0],
        ];
        foreach ($rekon as [$label, $val]) {
            $ws->setCellValue("B{$r}", $label)->setCellValue("F{$r}", $val);
            $ws->getStyle("F{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $r++;
        }

        $this->appendSignatures($ws, $r + 1, $d, ['B', 'E', 'G']);
        $this->autoWidths($ws, ['A' => 6, 'B' => 14, 'C' => 16, 'D' => 18, 'E' => 46, 'F' => 18, 'G' => 18]);
    }

    private function buildMonthlyReportSheet($ws, array $d): void
    {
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

        $this->appendSignatures($ws, $r + 2, $d, ['B', 'E', 'I']);
        $this->autoWidths($ws, ['A' => 5, 'B' => 13, 'C' => 42, 'D' => 15, 'E' => 16, 'F' => 16, 'G' => 15, 'H' => 15, 'I' => 15, 'J' => 15]);
    }

    private function buildTaxSheet($ws, array $d): void
    {
        $ws->setTitle('BUKU PAJAK');
        $this->sheetHeader($ws, 'BUKU PEMBANTU PAJAK', $d, 'M');

        $headers = ['No', 'No. Bukti', 'Tanggal', 'Uraian', 'Penerima / Toko', 'Nilai Kuitansi', 'DPP', 'PPN', 'PPh 22', 'PPh 21', 'PPh 4(2)', 'PPh 23', 'Terima Toko'];
        $ws->fromArray($headers, null, 'A8');
        $this->styleHeaderRow($ws, 'A8:M8');

        $r = 9;
        $t = ['gross' => '0.00', 'dpp' => '0.00', 'PPN' => '0.00', 'PPH22' => '0.00', 'PPH21' => '0.00', 'PPH4_2' => '0.00', 'PPH23' => '0.00', 'net' => '0.00'];
        foreach ($d['taxBook'] as $i => $row) {
            $t['gross']  = bcadd($t['gross'], $row['gross_amount'], 2);
            $t['dpp']    = bcadd($t['dpp'], $row['dpp'], 2);
            $t['PPN']    = bcadd($t['PPN'], $row['PPN'], 2);
            $t['PPH22']  = bcadd($t['PPH22'], $row['PPH22'], 2);
            $t['PPH21']  = bcadd($t['PPH21'], $row['PPH21'], 2);
            $t['PPH4_2'] = bcadd($t['PPH4_2'], $row['PPH4_2'], 2);
            $t['PPH23']  = bcadd($t['PPH23'], $row['PPH23'], 2);
            $t['net']    = bcadd($t['net'], $row['net_payee'], 2);

            $ws->fromArray([
                $i + 1,
                $row['doc_no'],
                tgl_indo($row['txn_date']),
                $row['description'],
                $row['payee_name'] ?: '-',
                (float) $row['gross_amount'],
                (float) $row['dpp'],
                (float) $row['PPN'],
                (float) $row['PPH22'],
                (float) $row['PPH21'],
                (float) $row['PPH4_2'],
                (float) $row['PPH23'],
                (float) $row['net_payee'],
            ], null, "A{$r}");
            $ws->getStyle("F{$r}:M{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
            $r++;
        }

        $ws->fromArray(['', '', '', 'TOTAL', '', (float) $t['gross'], (float) $t['dpp'], (float) $t['PPN'], (float) $t['PPH22'], (float) $t['PPH21'], (float) $t['PPH4_2'], (float) $t['PPH23'], (float) $t['net']], null, "A{$r}");
        $ws->getStyle("A{$r}:M{$r}")->getFont()->setBold(true);
        $ws->getStyle("F{$r}:M{$r}")->getNumberFormat()->setFormatCode('#,##0.00');
        $this->styleGrid($ws, "A8:M{$r}");
        $this->appendSignatures($ws, $r + 2, $d, ['B', 'F', 'K']);
        $this->autoWidths($ws, ['A' => 5, 'B' => 15, 'C' => 13, 'D' => 38, 'E' => 22, 'F' => 15, 'G' => 15, 'H' => 14, 'I' => 14, 'J' => 13, 'K' => 14, 'L' => 13, 'M' => 15]);
    }

    private function periodTitle(array $d): string
    {
        if (! empty($d['periodLabel'])) {
            return (string) $d['periodLabel'];
        }
        if (! empty($d['period'])) {
            return 'BULAN: ' . strtoupper(nama_bulan((int) $d['period']['month'])) . ' ' . $d['period']['year'];
        }

        return 'TAHUN ' . ($d['program']['fiscal_year'] ?? date('Y'));
    }

    private function sheetHeader($ws, string $title, array $d, string $lastCol): void
    {
        $ws->mergeCells("A1:{$lastCol}1")->setCellValue('A1', $title);
        $ws->mergeCells("A2:{$lastCol}2")->setCellValue('A2', $this->periodTitle($d));
        $ws->getStyle("A1:{$lastCol}2")->getFont()->setBold(true)->setSize(12);
        $ws->getStyle("A1:{$lastCol}2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $ws->setCellValue('A4', 'Nama Sekolah')->setCellValue('C4', ': ' . $d['school']['name']);
        $ws->setCellValue('A5', 'NPSN')->setCellValue('C5', ': ' . $d['school']['npsn']);
        $ws->setCellValue('A6', 'Kabupaten / Provinsi')->setCellValue('C6', ': ' . $d['school']['kabupaten'] . ' / ' . $d['school']['provinsi']);
    }

    private function appendSignatures($ws, int $startRow, array $d, array $cols): void
    {
        [$c1, $c2, $c3] = $cols;
        $off  = $d['officials'] ?? [];
        $city = $d['school']['signature_city'] ?: $d['school']['kabupaten'];
        $ws->setCellValue("{$c1}{$startRow}", 'Mengetahui,');
        $ws->setCellValue("{$c3}{$startRow}", $city . ', ' . tgl_indo($d['endDate'] ?? date('Y-m-d'), true));
        $r2 = $startRow + 1;
        $ws->setCellValue("{$c1}{$r2}", 'Kepala ' . $d['school']['name']);
        $ws->setCellValue("{$c2}{$r2}", 'Ketua P2SP');
        $ws->setCellValue("{$c3}{$r2}", 'Bendahara P2SP');

        $rName = $startRow + 5;
        $ws->setCellValue("{$c1}{$rName}", $off['kepala_sekolah']['name'] ?? '________________');
        $ws->setCellValue("{$c2}{$rName}", $off['ketua_p2sp']['name'] ?? '________________');
        $ws->setCellValue("{$c3}{$rName}", $off['bendahara']['name'] ?? '________________');
        $ws->getStyle("{$c1}{$rName}:{$c3}{$rName}")->getFont()->setBold(true);

        $rNip = $startRow + 6;
        $ws->setCellValue("{$c1}{$rNip}", 'NIP. ' . ($off['kepala_sekolah']['nip'] ?? '-'));
        $ws->setCellValue("{$c2}{$rNip}", 'NIP. ' . ($off['ketua_p2sp']['nip'] ?? '-'));
        $ws->setCellValue("{$c3}{$rNip}", 'NIP. ' . ($off['bendahara']['nip'] ?? '-'));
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
