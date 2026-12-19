<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Autentikasi (Publik)
$routes->get('login', 'AuthController::loginForm');
$routes->post('login', 'AuthController::attempt');
$routes->post('login/quick', 'AuthController::quickLogin');
$routes->post('logout', 'AuthController::logout');

// Semua rute aplikasi membutuhkan sesi terautentikasi
$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    // Dashboard & Konteks Multi-Sekolah
    $routes->get('/', 'DashboardController::index');
    $routes->get('dashboard', 'DashboardController::index');
    $routes->post('context/switch', 'ContextController::switchContext');

    // UI Kit Gallery
    $routes->get('ui', 'UiGalleryController::index');

    // Buku Keuangan (Fase 2) + Ekspor Pratinjau/PDF/Excel
    $routes->get('buku-bank', 'Finance\BankBookController::index');
    $routes->get('buku-bank/print', 'Report\BookExportController::printBook/bank');
    $routes->get('buku-bank/pdf', 'Report\BookExportController::pdfBook/bank');
    $routes->get('buku-bank/excel', 'Report\BookExportController::excelBook/bank');
    $routes->post('buku-bank/tranche', 'Finance\BankBookController::storeTranche');
    $routes->post('buku-bank/withdraw', 'Finance\BankBookController::storeWithdrawal');

    $routes->get('bkt', 'Finance\CashBookController::index');
    $routes->get('bkt/print', 'Report\BookExportController::printBook/bkt');
    $routes->get('bkt/pdf', 'Report\BookExportController::pdfBook/bkt');
    $routes->get('bkt/excel', 'Report\BookExportController::excelBook/bkt');
    $routes->get('bkt/tambah', 'Finance\CashBookController::createForm');
    $routes->post('bkt/store', 'Finance\CashBookController::storeExpense');
    $routes->get('transaksi/(:num)', 'Finance\CashBookController::show/$1');
    $routes->get('transaksi/(:num)/drawer', 'Finance\CashBookController::drawer/$1');
    $routes->post('transaksi/(:num)/approve', 'Finance\CashBookController::approve/$1');
    $routes->post('transaksi/(:num)/reverse', 'Finance\CashBookController::reverse/$1');
    $routes->post('transaksi/(:num)/lampiran', 'Finance\AttachmentController::upload/$1');
    $routes->get('lampiran/(:num)', 'Finance\AttachmentController::download/$1');

    $routes->get('bku', 'Finance\GeneralLedgerController::index');
    $routes->get('bku/print', 'Report\BookExportController::printBook/bku');
    $routes->get('bku/pdf', 'Report\BookExportController::pdfBook/bku');
    $routes->get('bku/excel', 'Report\BookExportController::excelBook/bku');

    // API JSON internal (terautentikasi)
    $routes->get('api/tax/preview', 'Finance\CashBookController::taxPreviewApi');
    $routes->get('api/payees/search', 'Master\PayeeController::searchApi');

    // Pajak, Bukti Setor & Pengaturan Pajak (Fase 3)
    $routes->get('pajak', 'Tax\TaxBookController::index');
    $routes->get('pajak/print', 'Report\BookExportController::printBook/pajak');
    $routes->get('pajak/pdf', 'Report\BookExportController::pdfBook/pajak');
    $routes->get('pajak/excel', 'Report\BookExportController::excelBook/pajak');
    $routes->get('pajak/setor', 'Tax\TaxDepositController::index');
    $routes->post('pajak/setor', 'Tax\TaxDepositController::store');
    $routes->post('pajak/setor/(:num)/ntpn', 'Tax\TaxDepositController::updateNtpn/$1');

    $routes->get('pengaturan/pajak', 'Tax\TaxSettingController::index');
    $routes->post('pengaturan/pajak/type', 'Tax\TaxSettingController::storeType', ['filter' => 'role:admin']);
    $routes->post('pengaturan/pajak/rule', 'Tax\TaxSettingController::storeRule', ['filter' => 'role:admin']);
    $routes->post('pengaturan/pajak/rule/(:num)/toggle', 'Tax\TaxSettingController::toggleActive/$1', ['filter' => 'role:admin']);
    $routes->post('pengaturan/pajak/rule/(:num)/confirm', 'Tax\TaxSettingController::confirmRule/$1', ['filter' => 'role:admin']);

    // Kuitansi & Laporan Bulanan (Fase 3)
    $routes->get('kuitansi', 'Report\ReceiptController::index');
    $routes->get('kuitansi/(:num)', 'Report\ReceiptController::show/$1');
    $routes->get('kuitansi/(:num)/pdf', 'Report\ReceiptController::pdf/$1');

    $routes->get('laporan/bulanan', 'Report\MonthlyReportController::index');
    $routes->get('laporan/bulanan/print', 'Report\MonthlyReportController::printView');
    $routes->get('laporan/bulanan/pdf', 'Report\MonthlyReportController::pdf');
    $routes->get('laporan/bulanan/excel', 'Report\MonthlyReportController::excel');

    // Periode & Jejak Audit (Fase 1 & 3)
    $routes->get('periode', 'PeriodController::index');
    $routes->post('periode', 'PeriodController::store');
    $routes->post('periode/(:num)/close', 'PeriodController::close/$1');
    $routes->post('periode/(:num)/reopen', 'PeriodController::reopen/$1', ['filter' => 'role:admin']);

    $routes->get('audit', 'AuditLogController::index', ['filter' => 'role:admin,ketua_p2sp,kepsek,auditor']);

    // Pendukung Proyek (Fase 4)
    $routes->get('honor', 'Project\HonorariumController::index');
    $routes->post('honor/anggota', 'Project\HonorariumController::storeMember');
    $routes->post('honor/generate', 'Project\HonorariumController::generatePeriod');
    $routes->post('honor/post-bkt', 'Project\HonorariumController::postToCashBook');
    $routes->get('honor/cetak', 'Project\HonorariumController::printReceipt');

    $routes->get('upah', 'Project\PayrollController::index');
    $routes->post('upah/pekerja', 'Project\PayrollController::storeWorker');
    $routes->post('upah/minggu', 'Project\PayrollController::storeWeek');
    $routes->post('upah/simpan-hok', 'Project\PayrollController::savePayroll');
    $routes->post('upah/post-bkt', 'Project\PayrollController::postWeekToCashBook');

    $routes->get('inventaris', 'Project\AssetController::index');
    $routes->post('inventaris/sync', 'Project\AssetController::syncFromTransactions');
    $routes->post('inventaris/(:num)', 'Project\AssetController::update/$1');

    $routes->get('rpd', 'Project\RpdController::index');
    $routes->post('rpd/store', 'Project\RpdController::storeRpd');
    $routes->post('rpd/item', 'Project\RpdController::storeItem');

    $routes->get('biaya-manajemen', 'Project\ManagementBudgetController::index');
    $routes->post('biaya-manajemen/seksi/(:num)', 'Project\ManagementBudgetController::updateSection/$1');

    // Impor Excel Multi-Sekolah (Fase 5)
    $routes->get('impor', 'ExcelImportController::index', ['filter' => 'role:admin,bendahara']);
    $routes->post('impor/preview', 'ExcelImportController::preview', ['filter' => 'role:admin,bendahara']);
    $routes->post('impor/sheet', 'ExcelImportController::switchSheet', ['filter' => 'role:admin,bendahara']);
    $routes->post('impor/commit', 'ExcelImportController::commit', ['filter' => 'role:admin,bendahara']);

    // Master Data (Fase 1)
    $routes->get('master/sekolah', 'Master\SchoolController::index');
    $routes->post('master/sekolah/store', 'Master\SchoolController::storeSchool', ['filter' => 'role:admin']);
    $routes->post('master/sekolah/update', 'Master\SchoolController::updateSchool');
    $routes->post('master/program/store', 'Master\SchoolController::storeProgram');
    $routes->post('master/program/update', 'Master\SchoolController::updateProgram');
    $routes->post('master/pejabat/save', 'Master\SchoolController::saveOfficials');

    $routes->get('master/rekening', 'Master\AccountController::index');
    $routes->post('master/rekening/(:num)', 'Master\AccountController::updateAccount/$1');

    $routes->get('master/penerima', 'Master\PayeeController::index');
    $routes->post('master/penerima', 'Master\PayeeController::store');
    $routes->post('master/penerima/(:num)', 'Master\PayeeController::update/$1');

    $routes->get('master/pengguna', 'Master\UserController::index', ['filter' => 'role:admin']);
    $routes->post('master/pengguna', 'Master\UserController::store', ['filter' => 'role:admin']);
    $routes->post('master/pengguna/(:num)/toggle', 'Master\UserController::toggleActive/$1', ['filter' => 'role:admin']);
});
