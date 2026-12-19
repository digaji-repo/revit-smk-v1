<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;

/**
 * Alat impor Excel bertahap dengan pratinjau (dry-run), deteksi masalah (#REF!, tanggal kosong/1899,
 * nomor bukti ganda, selisih saldo), dan laporan rekonsiliasi (Fase 5).
 */
final class ExcelImportService
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    /** Analisis file Excel (.xlsx / .xls) dan kembalikan ringkasan sheet, baris pratinjau, dan daftar masalah. */
    public function analyze(string $filePath, ?string $preferredSheet = null): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException('File Excel tidak ditemukan.');
        }

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $ss = $reader->load($filePath);

        $sheets = [];
        $formulaErrors = [];
        foreach ($ss->getSheetNames() as $idx => $name) {
            $ws = $ss->getSheet($idx);
            $maxRow = min(500, $ws->getHighestRow());
            $maxCol = $ws->getHighestColumn();
            $errCnt = 0;

            // Pindai galat rumus (#REF!, #VALUE!, #NAME?, #DIV/0!, #N/A)
            $sample = $ws->rangeToArray("A1:{$maxCol}{$maxRow}", null, true, false, true);
            foreach ($sample as $rNum => $cols) {
                foreach ($cols as $cLet => $val) {
                    if (is_string($val) && preg_match('/^#(REF!|VALUE!|NAME\?|DIV\/0!|N\/A)$/', trim($val))) {
                        $errCnt++;
                        if (count($formulaErrors) < 40) {
                            $formulaErrors[] = ['sheet' => $name, 'cell' => "{$cLet}{$rNum}", 'error' => trim($val)];
                        }
                    }
                }
            }
            $sheets[] = ['name' => $name, 'rows' => $ws->getHighestRow(), 'errors' => $errCnt];
        }

        // Pilih sheet target (otomatis cari BKT atau Buku Bank bila tidak ditentukan)
        $targetName = $preferredSheet;
        if (! $targetName || ! $ss->sheetNameExists($targetName)) {
            foreach ($sheets as $s) {
                if (preg_match('/(BKT|KAS\s*TUNAI|BUKU\s*BANK)/i', $s['name'])) {
                    $targetName = $s['name'];
                    break;
                }
            }
            $targetName = $targetName ?: ($sheets[0]['name'] ?? '');
        }

        $ws         = $ss->getSheetByName($targetName);
        $accountHint = preg_match('/BANK/i', $targetName) ? 'BANK' : 'CASH';
        $parsed     = $this->parseLedgerSheet($ws);

        return [
            'sheets'        => $sheets,
            'target_sheet'  => $targetName,
            'account_hint'  => $accountHint,
            'formula_errors' => $formulaErrors,
            'rows'          => $parsed['rows'],
            'issues'        => $parsed['issues'],
            'summary'       => $parsed['summary'],
        ];
    }

    /** Simpan hasil pratinjau valid ke database program aktif dan kembalikan laporan rekonsiliasi. */
    public function commit(array $analysis, int $programId, string $accountType, int $userId): array
    {
        $db  = $this->db ?? db_connect();
        $acc = $db->table('accounts')->where(['program_id' => $programId, 'type' => $accountType])->get()->getRowArray();
        if (! $acc) {
            throw new RuntimeException("Rekening {$accountType} tidak ditemukan pada program aktif.");
        }
        $catB = $db->table('cost_categories')->where('code', 'b')->get()->getRowArray();
        $catId = (int) ($catB['id'] ?? 2);
        $now  = date('Y-m-d H:i:s');

        $imported = 0;
        $skipped  = 0;
        $errors   = [];

        $db->transStart();
        foreach ($analysis['rows'] as $row) {
            if (! empty($row['has_error'])) {
                $skipped++;
                continue;
            }
            $txnDate = $row['date'];
            $docNo   = $row['doc_no'] ?: ('IMP-' . $row['excel_row']);
            $amount  = $row['in'] !== '0.00' ? $row['in'] : $row['out'];
            $dir     = $row['in'] !== '0.00' ? 'IN' : 'OUT';
            if (bccomp($amount, '0', 2) <= 0) {
                $skipped++;
                continue;
            }

            // Pastikan periode terbuka ada
            $y = (int) substr($txnDate, 0, 4);
            $m = (int) substr($txnDate, 5, 2);
            $period = $db->table('periods')->where(['program_id' => $programId, 'year' => $y, 'month' => $m])->get()->getRowArray();
            if (! $period) {
                $db->table('periods')->insert(['program_id' => $programId, 'year' => $y, 'month' => $m, 'status' => 'open', 'created_at' => $now, 'updated_at' => $now]);
                $periodId = (int) $db->insertID();
            } else {
                if ($period['status'] !== 'open') {
                    $errors[] = "Baris {$row['excel_row']} ({$docNo}): periode {$y}-{$m} sudah tertutup.";
                    $skipped++;
                    continue;
                }
                $periodId = (int) $period['id'];
            }

            // Lewati bila nomor bukti sudah ada di rekening ini
            if ($db->table('transactions')->where(['program_id' => $programId, 'account_id' => (int) $acc['id'], 'doc_no' => $docNo])->countAllResults() > 0) {
                $skipped++;
                continue;
            }

            $maxSeq = (int) ($db->query('SELECT COALESCE(MAX(seq_no), 0) m FROM transactions WHERE account_id = ?', [(int) $acc['id']])->getRow()->m ?? 0);
            $txnType = $dir === 'IN'
                ? ($accountType === 'BANK' ? 'tranche_receipt' : 'cash_withdrawal')
                : ($accountType === 'BANK' ? 'cash_withdrawal' : 'expense');

            $db->table('transactions')->insert([
                'program_id'  => $programId,
                'account_id'  => (int) $acc['id'],
                'period_id'   => $periodId,
                'txn_date'    => $txnDate,
                'direction'   => $dir,
                'txn_type'    => $txnType,
                'category_id' => $txnType === 'expense' ? $catId : null,
                'doc_no'      => $docNo,
                'seq_no'      => $maxSeq + 1,
                'description' => $row['description'],
                'amount'      => $amount,
                'status'      => 'draft',
                'created_by'  => $userId,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $txnId = (int) $db->insertID();

            if ($txnType === 'expense') {
                $db->table('transaction_items')->insert([
                    'transaction_id' => $txnId,
                    'line_no'        => 1,
                    'category_id'    => $catId,
                    'item_name'      => mb_substr($row['description'], 0, 250),
                    'qty'            => '1.000',
                    'unit'           => 'ls',
                    'unit_price'     => $amount,
                    'line_total'     => $amount,
                    'is_asset'       => 0,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            try {
                $db->table('transactions')->where('id', $txnId)->update([
                    'status' => 'posted', 'approved_by' => $userId, 'posted_at' => $now, 'updated_at' => $now,
                ]);
                $imported++;
            } catch (\Throwable $e) {
                $db->table('transactions')->where('id', $txnId)->delete();
                $errors[] = "Baris {$row['excel_row']} ({$docNo}): " . $e->getMessage();
                $skipped++;
            }
        }
        $db->transComplete();

        // Hitung saldo akhir sistem untuk laporan rekonsiliasi
        $sysRow = $db->query('SELECT saldo FROM v_ledger WHERE account_id = ? ORDER BY txn_date DESC, seq_no DESC, id DESC LIMIT 1', [(int) $acc['id']])->getRow();
        $sysBalance = $sysRow ? (string) $sysRow->saldo : (string) $acc['opening_balance'];
        $excelBal   = (string) ($analysis['summary']['last_excel_balance'] ?? '0.00');

        (new AuditService($db))->log('import_excel', $programId, 'commit_import', null, [
            'sheet' => $analysis['target_sheet'], 'account' => $accountType, 'imported' => $imported, 'skipped' => $skipped,
        ], $userId);

        return [
            'imported'        => $imported,
            'skipped'         => $skipped,
            'errors'          => $errors,
            'system_balance'  => $sysBalance,
            'excel_balance'   => $excelBal,
            'diff'            => bcsub($sysBalance, $excelBal, 2),
        ];
    }

    private function parseLedgerSheet($ws): array
    {
        $maxRow = min(400, $ws->getHighestRow());
        $maxCol = $ws->getHighestColumn();
        $grid   = $ws->rangeToArray("A1:{$maxCol}{$maxRow}", null, true, false, true);

        // Deteksi baris header kolom
        $colMap = ['date' => null, 'doc_no' => null, 'doc_suffix' => null, 'desc' => null, 'in' => null, 'out' => null, 'balance' => null];
        $headerRow = null;
        foreach ($grid as $rNum => $cols) {
            $joined = mb_strtolower(implode(' ', array_map(static fn ($v) => trim((string) $v), $cols)));
            if (str_contains($joined, 'tanggal') && str_contains($joined, 'uraian')) {
                $headerRow = $rNum;
                foreach ($cols as $cLet => $val) {
                    $v = mb_strtolower(trim((string) $val));
                    if (str_contains($v, 'tanggal')) $colMap['date'] = $cLet;
                    elseif (str_contains($v, 'bukti')) $colMap['doc_no'] = $cLet;
                    elseif (str_contains($v, 'uraian')) $colMap['desc'] = $cLet;
                    elseif (str_contains($v, 'masuk') || str_contains($v, 'penerimaan')) $colMap['in'] = $cLet;
                    elseif (str_contains($v, 'keluar') || str_contains($v, 'pengeluaran')) $colMap['out'] = $cLet;
                    elseif (str_contains($v, 'saldo')) $colMap['balance'] = $cLet;
                }
                break;
            }
        }

        $rows   = [];
        $issues = [];
        if ($headerRow === null) {
            $issues[] = 'Header kolom (Tanggal, Uraian, Masuk/Keluar, Saldo) tidak dikenali pada sheet ini.';
            return ['rows' => [], 'issues' => $issues, 'summary' => ['valid' => 0, 'invalid' => 0, 'total_in' => '0.00', 'total_out' => '0.00', 'last_excel_balance' => '0.00']];
        }

        $seenDocs   = [];
        $totalIn    = '0.00';
        $totalOut   = '0.00';
        $lastBal    = '0.00';
        $validCnt   = 0;
        $invalidCnt = 0;

        foreach ($grid as $rNum => $cols) {
            if ($rNum <= $headerRow + 1) {
                continue;
            }
            $rawDesc = $colMap['desc'] ? trim((string) ($cols[$colMap['desc']] ?? '')) : '';
            $rawIn   = $colMap['in'] ? $cols[$colMap['in']] : null;
            $rawOut  = $colMap['out'] ? $cols[$colMap['out']] : null;
            $rawBal  = $colMap['balance'] ? $cols[$colMap['balance']] : null;
            $rawDate = $colMap['date'] ? $cols[$colMap['date']] : null;
            $rawDoc  = $colMap['doc_no'] ? trim((string) ($cols[$colMap['doc_no']] ?? '')) : '';

            // Lewati baris kosong, baris total/jumlah, saldo awal, dan blok tanda tangan
            if ($rawDesc === '' && ! is_numeric($rawIn) && ! is_numeric($rawOut)) {
                continue;
            }
            if (preg_match('/^(jumlah|total|saldo\s*awal|mengetahui|kepala|ketua|bendahara)/i', $rawDesc)) {
                continue;
            }
            $inAmt  = is_numeric($rawIn) && (float) $rawIn > 0 ? bcadd(sprintf('%.2F', (float) $rawIn), '0', 2) : '0.00';
            $outAmt = is_numeric($rawOut) && (float) $rawOut > 0 ? bcadd(sprintf('%.2F', (float) $rawOut), '0', 2) : '0.00';
            if ($inAmt === '0.00' && $outAmt === '0.00') {
                continue; // baris sub-rincian barang atau catatan
            }

            $rowErrors = [];
            // Deteksi error rumus pada baris ini
            foreach ($cols as $cVal) {
                if (is_string($cVal) && preg_match('/^#(REF!|VALUE!|NAME\?|DIV\/0!|N\/A)$/', trim($cVal))) {
                    $rowErrors[] = 'Mengandung galat rumus ' . trim($cVal);
                }
            }

            // Parse tanggal
            $isoDate = $this->parseExcelDate($rawDate);
            if (! $isoDate) {
                $rowErrors[] = 'Tanggal kosong atau tidak valid';
            } elseif (str_starts_with($isoDate, '1899-')) {
                $rowErrors[] = 'Tanggal rusak (1899-12-30)';
            }

            if ($rawDoc !== '') {
                if (isset($seenDocs[$rawDoc])) {
                    $rowErrors[] = "Nomor bukti ganda ({$rawDoc})";
                }
                $seenDocs[$rawDoc] = true;
            }

            $exBal = is_numeric($rawBal) ? bcadd(sprintf('%.2F', (float) $rawBal), '0', 2) : null;
            if ($exBal !== null) {
                $lastBal = $exBal;
            }

            $hasErr = $rowErrors !== [];
            if ($hasErr) {
                $invalidCnt++;
                $issues[] = "Baris {$rNum} ({$rawDesc}): " . implode('; ', $rowErrors);
            } else {
                $validCnt++;
                $totalIn  = bcadd($totalIn, $inAmt, 2);
                $totalOut = bcadd($totalOut, $outAmt, 2);
            }

            $rows[] = [
                'excel_row'   => $rNum,
                'date'        => $isoDate,
                'doc_no'      => $rawDoc,
                'description' => $rawDesc ?: '(Tanpa uraian)',
                'in'          => $inAmt,
                'out'         => $outAmt,
                'excel_bal'   => $exBal,
                'has_error'   => $hasErr,
                'errors'      => $rowErrors,
            ];
        }

        return [
            'rows'    => $rows,
            'issues'  => $issues,
            'summary' => [
                'valid'              => $validCnt,
                'invalid'            => $invalidCnt,
                'total_in'           => $totalIn,
                'total_out'          => $totalOut,
                'last_excel_balance' => $lastBal,
            ],
        ];
    }

    private function parseExcelDate(mixed $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }
        if (is_numeric($val) && (float) $val > 0) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $val)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }
        $s = trim((string) $val);
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $s, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];
            $y = (int) $m[3];
            // d/m/Y bila hari > 12, atau default Indonesia dd/mm/yyyy
            [$d, $mo] = $b > 12 ? [$b, $a] : [$a, $b];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }
        $ts = strtotime($s);

        return $ts ? date('Y-m-d', $ts) : null;
    }
}
