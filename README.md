# SIM-REVIT — Sistem Informasi Manajemen Keuangan Revitalisasi Sekolah

Aplikasi web berbasis **MVC (CodeIgniter 4.7 + PHP 8.2+)** dan **MariaDB 10.11+ / MySQL 8+** untuk mengelola keuangan Program Revitalisasi Satuan Pendidikan secara terintegrasi (*Single Source of Truth*), menggantikan pencatatan manual di Excel.

Antarmuka dibangun dengan **Tailwind CSS v3**, **Alpine.js 3**, **Floating UI**, dan ikon **Lucide** (mendukung mode terang, mode gelap hitam matte, 5 pilihan warna tema UI di topbar, sidebar collapsible, CRUD via Modal + Preview Modal Bertingkat, Detail via Slide-Over, Toast kanan atas, dan input nominal Rupiah ternormalisasi).

Diuji pada: **PHP 8.2.12**, **CodeIgniter 4.7.7**, **MariaDB 10.11.14**.
Hasil verifikasi: `php spark rev:verify` **42/42 lulus**, PHPUnit **10/10 tests (140+ assertions) lulus**.

---

## Modul Aplikasi

| Modul | Fitur Utama |
|---|---|
| **Dashboard** | Ringkasan saldo Bank, Kas Tunai, realisasi belanja & progres anggaran, pajak belum disetor, grafik kategori & bulanan |
| **Buku Bank** | Pencatatan dana masuk Tahap 1 (70%) / Tahap 2 (30%), penarikan tunai berpasangan (`CA.n`), saldo berjalan otomatis |
| **Buku Kas Tunai (BKT)** | Belanja tunai via Modal CRUD dengan rincian barang, input nominal Rupiah ternormalisasi, pratinjau pajak real-time, unggah scan bukti, dan pratinjau Modal Bertingkat sebelum posting |
| **Buku Kas Umum (BKU)** | Otomatis gabungan Bank & Kas per jenis biaya (`a` Upah, `b` Bahan, `c` Alat, `d` Operasional) + rekonsiliasi penutupan kas |
| **Kuitansi** | Pratinjau dalam Modal Bertingkat, cetak, dan ekspor **PDF (DomPDF)** lengkap dengan terbilang, pajak, dan tanda tangan |
| **Pajak & Bukti Setor** | Mesin pajak dinamis berbasis aturan bertanggal (`tax_rules`) + simulator, Buku Pembantu Pajak (dengan kolom *Terima Toko*), input Kode Billing & **NTPN** |
| **Laporan Bulanan** | Matriks pengeluaran per kategori, Cover, cetak, ekspor **PDF (DomPDF)** dan **Excel 5-Sheet (`.xlsx` PhpSpreadsheet)** |
| **Pendukung Proyek** | Honor Panitia (PPh 21 otomatis + Posting ke BKT), Upah & Absensi Tukang Mingguan (+ Posting ke BKT), Buku Inventaris & BAST otomatis, RPD & Realisasi, Pembiayaan Manajemen per bobot |
| **Impor Excel** | Pratinjau *dry-run* multi-sekolah (`.xlsx`/`.xls`), deteksi `#REF!`, tanggal kosong/1899, nomor bukti ganda, dan laporan rekonsiliasi |
| **Kontrol & Multi-Sekolah** | Multi-sekolah & switcher program, RBAC 7 peran (`admin`, `bendahara`, `ketua_p2sp`, `kepsek`, `perencana`, `pengawas`, `auditor`), penguncian periode bulan, pembalikan transaksi, dan Jejak Audit otomatis |

---

## Prasyarat

- **PHP 8.2+** dengan ekstensi: `mysqli`, `bcmath`, `intl`, `mbstring`, `gd`, `zip`, `xml`, `fileinfo`
- **MariaDB 10.11+** atau **MySQL 8.0+** (mendukung *Window Functions*, `CHECK` constraints, `JSON`, dan *Triggers*)
- **Composer**
- **Node.js 18+** & **npm** (untuk kompilasi Tailwind CSS v3 & Alpine.js)

---

## Cara Instalasi & Menjalankan

```bash
# 1. Pasang dependensi PHP & frontend
composer install
npm install
npm run build

# 2. Salin env.contoh menjadi .env lalu sesuaikan koneksi MariaDB / MySQL
cp env.contoh .env

# 3. Buat database di MariaDB / MySQL, misalnya:
#    CREATE DATABASE 2026_sim_revit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 4. Jalankan migrasi (33 tabel, 4 view, 20 CHECK, 11 trigger native MariaDB/MySQL)
php spark migrate

# 5. Isi data awal:
#    - Lengkap dengan data contoh SMK Negeri 2 Pekalongan (untuk pengembangan/uji):
php spark db:seed DatabaseSeeder
#    - Atau hanya data acuan kategori & aturan pajak (untuk produksi):
#      php spark db:seed ReferenceSeeder

# 6. Verifikasi golden test (42/42 lulus)
php spark rev:verify

# 7. Jalankan server lokal
php spark serve --port 8080
```

Buka **`http://localhost:8080/login`** di browser.

---

## Mode Development vs Production

Pengaturan lingkungan dikendalikan lewat `CI_ENVIRONMENT` pada file `.env`:

- **`CI_ENVIRONMENT = development`**:
  - Halaman `/login` menampilkan **2 tombol Login Cepat** (*Masuk Cepat: Admin* dan *Masuk Cepat: Bendahara*) agar pengujian lokal lebih praktis tanpa mengetik ulang akun.
  - Kata sandi default akun contoh seed dapat diatur via `SEED_PASSWORD` di `.env` (default contoh: `Password123!`).
- **`CI_ENVIRONMENT = production`**:
  - Kedua tombol Login Cepat **otomatis disembunyikan** di tampilan login dan endpoint `/login/quick` diblokir oleh server (`404`).
  - Pastikan mengganti akun contoh dan memakai kata sandi kuat sebelum produksi.

---

## Menjalankan Uji Otomatis (PHPUnit)

```bash
# Golden test & database trigger guards
php spark rev:verify

# Suite Unit & Feature test (memakai database grup tests di .env)
vendor/bin/phpunit --no-coverage tests/unit/TaxAndFormatTest.php tests/feature/FinanceWorkflowTest.php tests/feature/HttpRoutesSmokeTest.php
```

---

## Struktur Database (33 Tabel)

| Kelompok | Tabel |
|---|---|
| **Master** | `schools`, `users`, `school_users`, `programs`, `program_officials`, `fund_tranches`, `accounts`, `cost_categories`, `payees`, `payee_tax_profiles`, `periods`, `document_sequences` |
| **Transaksi** | `transactions`, `transaction_items`, `attachments` |
| **Pajak** | `tax_types`, `tax_rules`, `tax_rule_tiers`, `tax_deposits`, `transaction_taxes` |
| **Perencanaan** | `rpd`, `rpd_items`, `management_budget_sections`, `management_budget_lines` |
| **Pendukung Proyek** | `committee_members`, `honorariums`, `workers`, `work_weeks`, `attendances`, `payroll_lines`, `assets` |
| **Audit** | `audit_logs` |
| **Views** | `v_ledger`, `v_monthly_cost`, `v_tax_summary`, `v_management_budget` |
