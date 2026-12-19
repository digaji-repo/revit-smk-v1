<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Uji menyeluruh seluruh rute HTTP MVC (Auth, RBAC, View rendering, API pajak, PDF, Excel, dan UI Kit).
 */
final class HttpRoutesSmokeTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $adminSession = [];
    private array $bendaharaSession = [];
    private int $programId = 0;
    private int $schoolId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $db   = db_connect();
        $prog = $db->table('programs')->where('name', 'Revitalisasi Sekolah 2026')->get()->getRowArray();
        $this->assertNotEmpty($prog);
        $this->programId = (int) $prog['id'];
        $this->schoolId  = (int) $prog['school_id'];

        $admin = $db->table('users')->where('email', 'admin@contoh.test')->get()->getRowArray();
        $bend  = $db->table('users')->where('email', 'bendahara@contoh.test')->get()->getRowArray();

        $this->adminSession = [
            'user_id'           => (int) $admin['id'],
            'user_name'         => $admin['name'],
            'user_email'        => $admin['email'],
            'active_school_id'  => $this->schoolId,
            'active_program_id' => $this->programId,
            'active_role'       => 'admin',
        ];
        $this->bendaharaSession = [
            'user_id'           => (int) $bend['id'],
            'user_name'         => $bend['name'],
            'user_email'        => $bend['email'],
            'active_school_id'  => $this->schoolId,
            'active_program_id' => $this->programId,
            'active_role'       => 'bendahara',
        ];
    }

    public function testUnauthenticatedRedirectsToLogin(): void
    {
        $res = $this->get('/');
        $res->assertRedirectTo('/login');

        $login = $this->get('/login');
        $login->assertOK();
        $login->assertSee('SIM Revitalisasi Sekolah');
        // Di luar mode development (mis. testing/production), tombol Isi Akun Cepat wajib tersembunyi
        $login->assertDontSee('Isi Akun Cepat (Mode Development)');
    }

    public function testRbacBlocksUnauthorizedRoles(): void
    {
        // Bendahara tidak boleh mengakses menu Admin (/master/pengguna) atau Audit (/audit)
        $resUsers = $this->withSession($this->bendaharaSession)->get('/master/pengguna');
        $resUsers->assertRedirectTo('/');

        $resAudit = $this->withSession($this->bendaharaSession)->get('/audit');
        $resAudit->assertRedirectTo('/');
    }

    public function testAllAuthenticatedPagesRenderCleanlyWithRealSeedData(): void
    {
        $pages = [
            '/'                => ['SMK Negeri 2 Pekalongan', 'Rp 1.200.450,00', 'Rp 826.238.750,00'],
            '/buku-bank'       => ['Buku Bank', '827.439.200,00', 'CA.1', 'CA.9'],
            '/bkt'             => ['Buku Kas Tunai (BKT)', '1/BK/2026', '60/BK/2026'],
            '/bkt/tambah'      => ['Catat Belanja Tunai (BKT)', 'Pratinjau Pajak Otomatis'],
            '/bku'             => ['Buku Kas Umum (BKU)', 'Rekonsiliasi Posisi Penutupan Kas'],
            '/pajak'           => ['Buku Pembantu Pajak', 'Terima Toko'],
            '/pajak/setor'     => ['Bukti Setor Pajak', 'Pajak Belum Disetor'],
            '/pengaturan/pajak?simulate=1&sim_date=2026-12-01&sim_amount=2975000&sim_category=b&sim_payee_kind=toko&sim_npwp=1' => ['Rp 294.819,82', 'Rp 40.202,70'],
            '/kuitansi'        => ['Daftar Kuitansi', '9/BK/2026'],
            '/laporan/bulanan' => ['Laporan Keuangan Bulanan'],
            '/periode'         => ['Periode', 'Penguncian Bulan'],
            '/honor'           => ['Honor Panitia P2SP', 'Yeni Pujiastuti'],
            '/upah'            => ['Upah', 'Absensi Tukang Mingguan'],
            '/inventaris'      => ['Buku Inventaris Hasil Pengadaan'],
            '/rpd'             => ['Rencana Penggunaan Dana (RPD)'],
            '/biaya-manajemen' => ['Pembiayaan Manajemen', 'Pengelolaan', 'Perencanaan', 'Pengawasan'],
            '/impor'           => ['Impor Excel', 'Laporan Rekonsiliasi', 'BUKU_GABUNGAN.xlsx'],
            '/master/sekolah'  => ['Sekolah, Program', 'Pejabat Penandatangan', '20329512'],
            '/master/rekening' => ['Rekening', 'Tahap Pencairan Dana'],
            '/master/penerima' => ['Master Penerima / Toko'],
            '/master/pengguna' => ['Pengguna', 'admin@contoh.test'],
            '/audit'           => ['Jejak Audit (Audit Log)'],
            '/ui'              => ['Galeri UI Kit (shadcn/ui Style)', 'Tampilkan Toast'],
        ];

        foreach ($pages as $url => $needles) {
            $res = $this->withSession($this->adminSession)->get($url);
            $res->assertOK();
            foreach ($needles as $needle) {
                $res->assertSee($needle);
            }
        }
    }

    public function testTaxPreviewApiAndReceiptPdfAndMonthlyExcelEndpoints(): void
    {
        $db    = db_connect();
        $catB  = (int) $db->table('cost_categories')->where('code', 'b')->get()->getRow()->id;
        $payee = $db->table('payees')->where('school_id', $this->schoolId)->where('kind', 'toko')->get()->getRowArray();

        // 1) AJAX Tax Preview API
        $api = $this->withSession($this->adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get("/api/tax/preview?txn_date=2026-12-01&amount=2975000&category_id={$catB}&payee_id=" . (int) $payee['id']);
        $api->assertOK();
        $json = json_decode($api->getJSON(), true);
        $this->assertTrue($json['ok']);
        $byCode = array_column($json['lines'], null, 'tax_code');
        $this->assertSame('294819.82', $byCode['PPN']['tax_amount']);
        $this->assertSame('40202.70', $byCode['PPH22']['tax_amount']);

        // 2) Detail Transaksi, Slide-Over Drawer & Kuitansi PDF
        $txn = $db->table('transactions')->where(['program_id' => $this->programId, 'doc_no' => '9/BK/2026'])->get()->getRowArray();
        $show = $this->withSession($this->adminSession)->get('/transaksi/' . (int) $txn['id']);
        $show->assertOK();
        $show->assertSee('9/BK/2026');

        $drawer = $this->withSession($this->adminSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/transaksi/' . (int) $txn['id'] . '/drawer');
        $drawer->assertOK();
        $drawer->assertSee('Pratinjau Kuitansi');

        $kPdf = $this->withSession($this->adminSession)->get('/kuitansi/' . (int) $txn['id'] . '/pdf');
        $kPdf->assertOK();
        $this->assertStringStartsWith('%PDF-', (string) $kPdf->response()->getBody());

        // 3) Laporan Bulanan PDF & Excel
        $nov = $db->table('periods')->where(['program_id' => $this->programId, 'year' => 2026, 'month' => 11])->get()->getRowArray();
        $mPdf = $this->withSession($this->adminSession)->get('/laporan/bulanan/pdf?period_id=' . (int) $nov['id']);
        $mPdf->assertOK();
        $this->assertStringStartsWith('%PDF-', (string) $mPdf->response()->getBody());

        $mXlsx = $this->withSession($this->adminSession)->get('/laporan/bulanan/excel?period_id=' . (int) $nov['id']);
        $mXlsx->assertOK();
        $this->assertStringStartsWith('PK', (string) $mXlsx->response()->getBody());

        // 4) Ekspor individual Print, PDF & Excel untuk Buku Bank, BKT, BKU, dan Buku Pajak
        foreach (['buku-bank', 'bkt', 'bku', 'pajak'] as $prefix) {
            $pHtml = $this->withSession($this->adminSession)->get("/{$prefix}/print?period_id=" . (int) $nov['id']);
            $pHtml->assertOK();
            $pHtml->assertSee('SMK Negeri 2 Pekalongan');

            $pPdf = $this->withSession($this->adminSession)->get("/{$prefix}/pdf?period_id=" . (int) $nov['id']);
            $pPdf->assertOK();
            $this->assertStringStartsWith('%PDF-', (string) $pPdf->response()->getBody());

            $pXlsx = $this->withSession($this->adminSession)->get("/{$prefix}/excel?period_id=" . (int) $nov['id']);
            $pXlsx->assertOK();
            $this->assertStringStartsWith('PK', (string) $pXlsx->response()->getBody());
        }
    }
}
