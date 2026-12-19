<?php

declare(strict_types=1);

use App\Services\ExcelExportService;
use App\Services\ExcelImportService;
use App\Services\PdfExportService;
use App\Services\PostTransactionService;
use App\Services\ReportService;
use CodeIgniter\Test\CIUnitTestCase;

final class FinanceWorkflowTest extends CIUnitTestCase
{
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();
        helper(['format', 'icon']);
        $this->db = db_connect();
    }

    public function testPostTransactionServiceEnforcesBusinessRulesInsideRollback(): void
    {
        $prog = $this->db->table('programs')->where('name', 'Revitalisasi Sekolah 2026')->get()->getRowArray();
        $this->assertNotEmpty($prog, 'Database seed harus sudah dijalankan.');
        $pid  = (int) $prog['id'];
        $user = (int) $this->db->table('users')->where('email', 'bendahara@contoh.test')->get()->getRow()->id;
        $catB = (int) $this->db->table('cost_categories')->where('code', 'b')->get()->getRow()->id;

        $svc = new PostTransactionService($this->db);

        // Uji penolakan saldo minus (BR-03)
        try {
            $svc->recordExpense($pid, [
                'txn_date'    => '2026-12-20',
                'description' => 'Uji melebihi saldo kas',
                'payee_id'    => null,
            ], [
                ['item_name' => 'Material Besar', 'qty' => '1', 'unit' => 'ls', 'unit_price' => '999999999', 'category_id' => $catB],
            ], $user, true);
            $this->fail('Seharusnya ditolak karena melebihi saldo kas.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Saldo kas tidak cukup', $e->getMessage());
        }

        // Uji penolakan belanja tanpa rincian barang (BR-04)
        try {
            $svc->recordExpense($pid, [
                'txn_date'    => '2026-12-20',
                'description' => 'Uji tanpa rincian',
            ], [], $user, true);
            $this->fail('Seharusnya ditolak karena tanpa rincian barang.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('rincian barang', $e->getMessage());
        }

        // Uji alur sukses pada DB uji: catat belanja dengan aset (BR-01, BR-04, BR-12) lalu balikkan (BR-08)
        $txnId = $svc->recordExpense($pid, [
            'txn_date'    => '2026-12-21',
            'description' => 'Pembelian Lemari Arsip Uji PHPUnit',
            'payee_id'    => null,
        ], [
            ['item_name' => 'Lemari Arsip Besi Uji', 'qty' => '1', 'unit' => 'unit', 'unit_price' => '500000', 'category_id' => $catB, 'is_asset' => 1],
        ], $user, true);
        $this->assertGreaterThan(0, $txnId);

        // Pastikan aset otomatis terbentuk di tabel assets (BR-12)
        $asset = $this->db->table('assets')->where('name', 'Lemari Arsip Besi Uji')->get()->getRowArray();
        $this->assertNotEmpty($asset);
        $this->assertSame('500000.00', (string) $asset['acquisition_value']);

        // Pastikan audit_logs mencatat posting transaksi
        $audit = $this->db->table('audit_logs')->where(['entity' => 'transactions', 'entity_id' => $txnId, 'action' => 'post_expense'])->get()->getRowArray();
        $this->assertNotEmpty($audit);

        // Pastikan pembalikan transaksi bekerja (BR-08)
        $revId = $svc->reverseTransaction($pid, $txnId, '2026-12-22', 'Uji pembalikan otomatis PHPUnit', $user);
        $rev   = $this->db->table('transactions')->where('id', $revId)->get()->getRowArray();
        $this->assertSame('IN', $rev['direction']);
        $this->assertSame('reversal', $rev['txn_type']);
        $this->assertSame($txnId, (int) $rev['reversal_of_id']);
    }

    public function testMonthlyReportGeneratesValidPdfAndXlsx(): void
    {
        $prog   = $this->db->table('programs')->where('name', 'Revitalisasi Sekolah 2026')->get()->getRowArray();
        $period = $this->db->table('periods')->where(['program_id' => (int) $prog['id'], 'year' => 2026, 'month' => 11])->get()->getRowArray();

        $report = (new ReportService($this->db))->getMonthlyReportData((int) $prog['id'], $period);
        $this->assertSame('627439200.00', $report['bankClosing']);
        $this->assertSame('2500.00', $report['cashClosing']);

        // PDF DomPDF
        $html = view('reports/monthly_print', $report + ['title' => 'Test', 'pageSize' => 'A4 landscape', 'forPdf' => true]);
        $pdf  = (new PdfExportService())->renderHtml($html, 'A4', 'landscape');
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertGreaterThan(2000, strlen($pdf));

        // Excel PhpSpreadsheet (.xlsx = ZIP PK header)
        $xlsx = (new ExcelExportService())->generateMonthlyWorkbook($report);
        $this->assertStringStartsWith('PK', $xlsx);
        $this->assertGreaterThan(5000, strlen($xlsx));
    }

    public function testExcelImportServiceAnalyzesRealDataFilesSafely(): void
    {
        $importer = new ExcelImportService($this->db);

        // 1) SMK Negeri 3 Pekalongan (BUKU_GABUNGAN.xlsx)
        $f3 = ROOTPATH . 'DATA/BUKU_GABUNGAN.xlsx';
        if (is_file($f3)) {
            $res = $importer->analyze($f3, 'BKT OKT');
            $this->assertSame('BKT OKT', $res['target_sheet']);
            $this->assertGreaterThan(10, $res['summary']['valid']);
        }

        // 2) SMK Negeri 2 Pekalongan (memiliki #REF! di KWITANSI/BUKU BANK -> harus terdeteksi tanpa crash)
        $f2 = ROOTPATH . 'DATA/1. BKU, BKT, BUKU BANK SMK 2.xls';
        if (is_file($f2)) {
            $res = $importer->analyze($f2);
            $this->assertNotEmpty($res['sheets']);
            $this->assertGreaterThan(0, count($res['formula_errors']), 'Seharusnya mendeteksi sel #REF! di file SMK 2');
        }
    }
}
