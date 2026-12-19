# Skema Database dan Seed: Sistem Keuangan Revitalisasi Sekolah

Paket migrasi, seeder, mesin pajak, dan perintah verifikasi untuk **CodeIgniter 4 + PostgreSQL**.
Data seed berasal dari Excel Anda (SMK Negeri 2 Pekalongan, Revitalisasi Sekolah 2026, November dan Desember).

Diuji di: PHP 8.3, CodeIgniter 4.7.7, PostgreSQL 16. Hasil `php spark rev:verify`: **42 dari 42 uji lulus**.

## Isi paket

```
app/
  Database/
    BaseMigration.php                     helper (tipe uang, FK, JSONB, dst.)
    Migrations/   6 file                  33 tabel, 4 view, 4 trigger, 20 aturan CHECK
    Seeds/        ReferenceSeeder         kategori biaya, jenis dan aturan pajak (aman untuk produksi)
                  SchoolProgramSeeder     sekolah, pengguna, program, pejabat, tahap dana, rekening, periode, panitia, pagu manajemen
                  TransactionSeeder       1 penerimaan, 9 penarikan tunai, 60 belanja, 129 rincian barang, 56 baris pajak
                  DatabaseSeeder          menjalankan ketiganya berurutan
    SeedData/     transactions_2026.json  hasil ekstraksi BKT dan BKU
                  golden.json             angka acuan dari Excel (saldo, pajak) untuk verifikasi
  Libraries/TaxCalculator.php             mesin pajak berbasis aturan (BCMath)
  Commands/VerifySeed.php                 php spark rev:verify
docs/schema_postgres.sql                  dump skema untuk dibaca/ditinjau
env.contoh                                contoh konfigurasi .env
```

## Cara pakai

Prasyarat: PHP 8.2+, ekstensi `intl`, `mbstring`, `pgsql`, `bcmath`, dan PostgreSQL 14+.

```bash
# 1. Salin folder app/ ke proyek CodeIgniter 4 Anda (gabungkan dengan app/ yang ada)
# 2. Salin isi env.contoh ke .env dan sesuaikan koneksi database
# 3. Buat database kosong, lalu:
php spark migrate
php spark db:seed DatabaseSeeder
php spark rev:verify
```

Untuk produksi tanpa data kasus: `php spark db:seed ReferenceSeeder` saja.
Seeder aman dijalankan ulang: bila data sudah ada, dilewati.
Mengulang dari nol: `php spark migrate:rollback -b 0 && php spark migrate`.

## Isi seed

| Data | Isi |
|---|---|
| Sekolah dan program | SMK Negeri 2 Pekalongan (NPSN 20329512), Revitalisasi Sekolah 2026, anggaran Rp 1.182.056.000 |
| Tahap dana | Tahap 1 = 70% = Rp 827.439.200 (diterima 23 Nov 2026), Tahap 2 = Rp 354.616.800 (direncanakan) |
| Pejabat | Kepala sekolah, ketua P2SP, bendahara, perencana, pengawas, pelaksana (nama dan NIP dari INPUT DATA) |
| Pengguna | 4 akun contoh: admin, bendahara, ketua.p2sp, kepsek (`@contoh.test`). Ganti sebelum dipakai sungguhan |
| Rekening | Bank Revitalisasi dan Kas Tunai, saldo awal 0 (dana masuk dicatat sebagai transaksi) |
| Periode | November dan Desember 2026, terbuka |
| Transaksi | 1 penerimaan tahap 1, CA.1 sampai CA.9, 1/BK/2026 sampai 60/BK/2026, urutan sama dengan BKT Excel |
| Penerima | 18 penerima (toko, perencana, pengawas) |
| Pajak | 56 baris, dihitung mesin pajak dari tabel `tax_rules`, bukan disalin dari Excel |
| Aturan pajak | 10 aktif dan 2 nonaktif. Semua bertanda `needs_confirmation = 1` |
| Panitia | 6 anggota dengan `tax_group` untuk PPh 21 |
| Pagu manajemen | Bobot dari sheet Pembiayaan Manajemen. Total per seksi adalah CONTOH dari Excel |

Sengaja tidak dimasukkan: NIK, NPWP, dan nomor rekening. Isi lewat aplikasi.

## Hasil verifikasi (`php spark rev:verify`)

- **Saldo cocok dengan Excel:** bank akhir Des Rp 0, bank akhir Nov Rp 627.439.200, kas tunai akhir Nov Rp 2.500, kas tunai akhir Des Rp 1.200.450.
- **Jumlah:** 60 belanja tunai, 9 penarikan, total belanja Rp 826.238.750.
- **Rekap kategori** (dari view): upah Rp 204.215.000, bahan Rp 561.888.750, alat Rp 11.925.000, operasional Rp 48.210.000.
- **Pajak:** 12 bukti di PAJAK-NOV/DES (PPN, PPh 22, PPh 4(2)) cocok sampai Rp 0,01. Total November: PPN 10.864.878,38 dan PPh 4(2) 1.381.625,00 sama persis. PPh 22 November 1.481.574,33 (Excel 1.481.574,32; selisih 1 sen karena Excel menjumlah nilai yang belum dibulatkan).
- **12 bukti yang tidak dipotong di Excel** juga tidak dipotong oleh sistem.
- **Aturan database:** posted tidak bisa diubah/dihapus, rincian dan pajak posted terkunci, periode tertutup menolak tulisan, tanggal harus sesuai bulan periode, nomor bukti ganda ditolak, saldo tidak boleh minus, total rincian harus sama dengan nilai transaksi, nilai nol ditolak, metode pajak tak dikenal ditolak, aturan pajak bentrok ditolak, tarif mengikuti tanggal.

## Asumsi dan temuan di Excel Anda (mohon dicek)

1. **Ambang Rp 2.000.000.** Transaksi di bawahnya (Rp 500 rb, 1,235 jt, 1,851 jt) tidak dipotong di PAJAK-NOV/DES, yang di atasnya dipotong. Saya jadikan `min_amount` (berlaku bila nilai **lebih besar** dari angka itu). Ini kesimpulan dari data, bukan dari peraturan. Perlu konfirmasi.
2. **PPh 4(2) upah dinonaktifkan.** INPUT DATA menyebut upah (kode a) kena PPh 4(2), tetapi upah mingguan tidak dipotong di sheet pajak. Aturan `PPH4_2_UPAH` ada, nonaktif.
3. **PPN 12% (DPP nilai lain)** ada sebagai aturan contoh, nonaktif. Metode dan tanggal berlakunya belum jelas.
4. **Sheet PAJAK-DES hanya sampai 24/BK/2026.** Bukti 25 sampai 60 di Desember dihitung sistem memakai aturan yang sama (misalnya PPh 23 sewa alat Rp 238.500 dari Mahanta Rental Teknik). Belum ada pembanding di Excel.
5. **Semua toko dianggap ber-NPWP** (pola 1,5% di Excel). Perencana dan pengawas juga. Ubah di profil pajak penerima.
6. **Kode kategori.** Item "MMT Papan Nama Program" berkode `a` (upah) di BKU. Kemungkinan salah kode. Saya seed apa adanya agar total cocok dengan Excel.
7. **Perencanaan dan pengawasan** berkode `d` (operasional), sesuai BKU.
8. **Pajak 4(2) perencana/pengawas** dihitung 3,5% dari bruto tanpa PPN, sesuai 3/BK dan 4/BK.
9. **Honor panitia**: tarif PPh 21 per `tax_group` (golongan IV 15%, III 5%, non-PNS 50% x 5%) sesuai rumus di HONOR PANITIA. Belum ada transaksi honor di seed karena tidak tercatat di BKT.
10. **Sheet lain di Excel yang belum diseed:** RPD (kosong/templat), absensi dan upah tukang (masih berisi data lama sekolah lain), kuitansi (penuh `#REF!`). Tabelnya sudah ada.

## Catatan desain (beda kecil dari dokumen rancangan)

- Nomor bukti unik per `(program_id, account_id, doc_no)`, bukan per program, karena kode `CA.n` dipakai bersama oleh sisi bank (keluar) dan sisi kas (masuk).
- Kategori biaya ada di tingkat **rincian** (sama seperti kolom Jenis di BKU) dan di tabel `cost_categories`, bukan teks tetap.
- Status NPWP dan `tax_group` ada di `payee_tax_profiles`, bukan di `payees`.
- `tax_rules` tidak punya kolom `direction`; arah dipotong/ditambahkan ada di `tax_types.kind`. Ada kolom `factor` (DPP nilai lain) dan `needs_confirmation`.
- Tabel tambahan `management_budget_sections` menyimpan total per seksi; pagu baris = bobot x total (view `v_management_budget`).
- Laporan dibuat dari view: `v_ledger` (buku besar dengan saldo berjalan), `v_monthly_cost`, `v_tax_summary`, `v_management_budget`.

## Tabel

| Kelompok | Tabel |
|---|---|
| Master | schools, users, school_users, programs, program_officials, fund_tranches, accounts, cost_categories, payees, payee_tax_profiles, periods, document_sequences |
| Transaksi | transactions, transaction_items, attachments |
| Pajak | tax_types, tax_rules, tax_rule_tiers, tax_deposits, transaction_taxes |
| Perencanaan | rpd, rpd_items, management_budget_sections, management_budget_lines |
| Pendukung proyek | committee_members, honorariums, workers, work_weeks, attendances, payroll_lines, assets |
| Audit | audit_logs |

## Keterbatasan

- **Trigger hanya untuk PostgreSQL.** Migrasi lain memakai Forge dan seharusnya jalan di MySQL 8, tetapi **belum diuji** di sana. Di MySQL, aturan trigger harus dijaga di aplikasi.
- `audit_logs` baru tabelnya; pengisinya (filter model) belum dibuat.
- Mesin pajak belum menangani penggantian manual (`is_overridden`) dan pembuatan setoran (`tax_deposits`); kolomnya sudah ada.
- Seeder menyertakan kata sandi hanya lewat `SEED_PASSWORD` atau acak. Jangan memakai akun contoh di produksi.
