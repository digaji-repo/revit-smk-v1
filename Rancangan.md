Rancangan Sistem Keuangan Program Revitalisasi Sekolah
Draf v0.1 · 19 Desember 2026 · Disusun dari analisis BKU_BKT_LB.xlsx dan 1__BKU__BKT__BUKU_BANK_SMK_2.xls
1. Ringkasan
Saat ini seluruh pengelolaan keuangan Program Revitalisasi Satuan Pendidikan (dana dari Direktorat PSMP) dikerjakan di Excel. Ada sekitar 30 sheet yang saling terhubung lewat rumus: Buku Bank, Buku Kas Tunai (BKT), Buku Kas Umum (BKU), kuitansi, pajak, honor panitia, upah tukang mingguan, inventaris, RPD, dan laporan keuangan bulanan.
Intinya, semua sheet itu adalah tampilan berbeda dari satu kumpulan transaksi yang sama. Karena di Excel tiap tampilan harus diketik atau di-link manual, hasilnya rawan salah dan sulit diulang untuk sekolah atau bulan lain.
Rekomendasi utama dokumen ini:
• Catat setiap transaksi sekali saja di database. Semua buku dan laporan dibuat otomatis dari data itu.
• Pajak dihitung otomatis dari aturan tarif yang bisa diatur, bukan rumus yang disalin ke tiap baris.
• Keluaran (PDF/Excel) dibuat mirip format yang sekarang dipakai, supaya bendahara dan pemeriksa tidak perlu belajar format baru.
• Sistem dibangun bertahap. Tahap pertama cukup mengganti inti: bank, kas tunai, BKU, pajak, dan laporan bulanan.
2. Hasil Analisis Excel Saat Ini
2.1 Modul yang ditemukan
Modul	Sheet di Excel	Isi utama
Data sekolah	INPUT DATA	Nama sekolah, NPSN, kepala sekolah, ketua P2SP, bendahara, perencana, pengawas, aturan pajak
Buku Bank	BUKU BANK	Dana masuk per tahap dari Direktorat PSMP, penarikan tunai (kode CA.1, CA.2, dst), saldo bank
Buku Kas Tunai	BKT	Tiap pengeluaran tunai beserta rincian barang (jumlah, satuan, nama, harga satuan), nomor bukti n/BK/2026, saldo tunai
Buku Kas Umum	BKU	Penerimaan dan pengeluaran per bulan, diberi jenis biaya a/b/c/d
Kuitansi	KWITANSI	Daftar kuitansi: penerima, NPWP/NIK, jumlah, DPP, PPN, PPh, tanda tangan
Pajak	PAJAK-NOV, PAJAK-DES, Buku Pajak	Buku pembantu pajak per transaksi
Setor pajak	Bukti Setor Pajak	Jumlah setor, NTPN, masa pajak, tanggal setor, data toko
Honor	HONOR PANITIA	Daftar tanda terima honor panitia, PPh 21
Upah tukang	UPAH TK, ABSENSI	Absensi harian, jumlah HOK, insentif mingguan, tanda tangan/cap jempol
Inventaris	Buku Inventaris	Barang hasil pengadaan: tanggal, BAST, nama, jumlah, harga, nilai, kondisi
Perencanaan dana	RPD, rpd ok	Rencana penggunaan dana per pekerjaan (volume x harga satuan)
Biaya manajemen	Pembiayaan Manajemen	Pembagian biaya pengelolaan dan perencanaan berdasarkan bobot persen
Laporan	LAP. KEU BULANAN, COVER	Matriks pengeluaran per jenis (upah, bahan, alat, operasional) dan sisa tunai
2.2 Alur data yang sebenarnya terjadi
1.  Dana masuk dari Direktorat PSMP dicatat di Buku Bank (tahap 1 = 70% dari anggaran, tahap 2 = sisanya 30%).
2.  Bendahara menarik tunai dari bank. Penarikan dicatat di Buku Bank (keluar) dan di BKT (masuk) dengan kode CA.n.
3.  Setiap belanja tunai dicatat di BKT dengan nomor bukti berurutan dan rincian barang. Saldo tunai berkurang.
4.  BKU mengambil ulang transaksi BKT dan memberi jenis biaya: a upah, b bahan, c alat, d operasional.
5.  Dari nilai kuitansi dihitung DPP, PPN, PPh sesuai jenis dan status NPWP penerima, lalu masuk ke buku pajak dan bukti setor.
6.  Barang yang dibeli dimasukkan ke inventaris dengan nomor BAST.
7.  Di akhir bulan, laporan keuangan bulanan menjumlahkan semuanya, lalu dicetak dengan cover dan tanda tangan Kepala Sekolah, Ketua P2SP, dan Bendahara.
Beberapa kontrol manual sudah ada. Misalnya di Buku Kas Tunai November ada kolom pembanding (=F9=I9) yang mencocokkan nilai BKU dengan nilai kuitansi. Kontrol seperti ini sebaiknya dijadikan validasi otomatis.
2.3 Aturan bisnis yang tertanam di rumus
Aturan	Isi yang ditemukan di file
Nomor bukti	nomor urut/BK/tahun, dihitung dengan penghitung manual
Jenis biaya	a upah, b bahan, c alat, d operasional
PPN	Harga sudah termasuk pajak. DPP = 100/111 x harga, PPN = 11/111 x harga
PPh 22	1,5% x DPP (ber-NPWP), 3% (tanpa NPWP). Untuk bahan, alat, dan barang operasional
PPh 4 ayat 2	3,5% (ber-NPWP), 6% (tanpa NPWP). Untuk upah dan tenaga ahli (perencana/pengawas)
PPh 23	2% (ber-NPWP), 4% (tanpa NPWP). Untuk sewa alat, katering, percetakan
PPh 21 honor	Dihitung 15% dari honor panitia
Tahap dana	Tahap 1 = 70% anggaran, tahap 2 = sisanya
Biaya manajemen	Dibagi per bobot. Contoh pengelolaan: honor P2S 30%, perjalanan dinas 25%, konsumsi rapat 25%, PBL 10%, laporan 4%, dokumentasi 4%, administrasi/BAST 2%
Progres	Total pengeluaran dibagi anggaran (muncul di sel J8 Buku Bank)
Catatan: di sheet INPUT DATA ada penyebutan “PPN 12%” dengan DPP 11/12, sementara kolom kuitansi memakai 11%. Aturan PPN ini perlu dipastikan ke konsultan pajak atau juknis resmi sebelum dikunci di sistem. Karena itu tarif pajak harus bisa diatur, bukan ditulis mati di kode.
2.4 Masalah yang ditemukan
Kesalahan dan risiko data
• Sheet KWITANSI penuh #REF! di banyak baris (tanggal, uraian, nomor bukti, jumlah), dan Buku Bank punya =J16-#REF!. Artinya link ke sheet yang sudah dihapus atau diganti.
• Ada link ke file luar ([1]REKAP, [1]B-MAN) di BKT dan Pembiayaan Manajemen. Link ini putus kalau file asal dipindah.
• Beberapa nilai diketik langsung menggantikan rumus (misalnya K12 di Buku Pajak, H19 = -H20). Hasilnya tidak ikut berubah kalau input berubah.
• Rentang SUM tidak seragam, misalnya total Masuk E6:E9 tetapi total Keluar F6:F10.
• Saldo awal bulan diketik manual atau ditarik dari sheet bulan lalu lewat rujukan sel tunggal. Satu salah baris bisa menggeser seluruh saldo.
Masalah proses
• Identitas sekolah tercampur dari template lama: INPUT DATA berisi SMK Negeri 2 Pekalongan, UPAH TK masih “SMP NEGERI 1 TIRTO”, ABSENSI masih Juni 2026, RPD masih “SLB ....”, sedangkan file lain atas nama SMK Negeri 1 Lebakbarang.
• Satu sheet per bulan (OKT, NOV, DES) dan nomor baris manual. Menambah transaksi di tengah berarti menggeser rumus.
• Rincian barang hidup di dalam BKT (baris bertingkat, sel gabungan) sehingga sulit dicari dan dipakai ulang untuk inventaris.
• Bukti (scan) tidak terhubung ke transaksi.
• Tidak ada jejak siapa mengubah apa, dan tidak ada penguncian bulan yang sudah dilaporkan.
• Pengetikan ganda: satu transaksi diketik ulang di BKT, BKU, kuitansi, pajak, inventaris, dan laporan.
2.5 Kesimpulan analisis
Model data sebenarnya sederhana: rekening (bank, kas tunai) berisi transaksi, transaksi berisi rincian barang, dan pajak dihitung dari transaksi. Semua buku dan laporan adalah kueri atas data ini. Itulah dasar rancangan sistem di bawah.
3. Product Requirements Document (PRD)
3.1 Latar belakang
Bendahara dan panitia pembangunan satuan pendidikan (P2SP) mengelola dana revitalisasi ratusan juta sampai miliaran rupiah, dan wajib melaporkannya dengan format baku. Pengelolaan di Excel memakan waktu, rawan salah, dan sulit diperiksa.
3.2 Tujuan
Tujuan	Ukuran keberhasilan
Input sekali	Satu transaksi tidak pernah diketik lebih dari sekali
Laporan akurat	Saldo bank, saldo tunai, dan total laporan bulanan selalu cocok. Selisih terdeteksi otomatis
Hemat waktu	Penyusunan laporan bulanan dari beberapa hari menjadi di bawah 30 menit
Patuh pajak	Pajak per transaksi dihitung otomatis, rekap setor siap pakai
Dapat diaudit	Setiap perubahan tercatat, bulan yang sudah dilaporkan terkunci
Format dikenal	Cetakan mirip format Excel yang sekarang
3.3 Bukan tujuan (tahap awal)
• Bukan software akuntansi umum (tidak ada jurnal ganda penuh, neraca, laba rugi).
• Tidak terhubung langsung ke bank atau sistem pajak (e-Billing/DJP). Nomor NTPN diinput manual.
• Tidak ada aplikasi mobile native. Cukup web yang responsif.
3.4 Pengguna dan peran
Peran	Tugas
Bendahara	Input transaksi, kuitansi, pajak, honor, upah. Cetak laporan
Ketua P2SP	Menyetujui pengeluaran, melihat laporan
Kepala Sekolah	Melihat dan mengetahui laporan (tanda tangan “Mengetahui”)
Perencana / Pengawas	Melihat RPD dan progres, tidak mengubah keuangan
Admin	Kelola sekolah, pengguna, tarif pajak, penguncian periode
Pemeriksa (read only)	Melihat semua data dan jejak perubahan
3.5 Kebutuhan fungsional
Prioritas: P0 wajib di rilis pertama, P1 rilis kedua, P2 nanti.
Kode	Fitur	Penjelasan	Prioritas
F1	Data sekolah dan program	Profil sekolah, NPSN, pejabat penandatangan, nomor rekening, anggaran total, tahap pencairan	P0
F2	Buku Bank	Catat dana masuk dan penarikan. Saldo berjalan otomatis	P0
F3	Buku Kas Tunai	Catat belanja tunai dengan rincian barang (jumlah, satuan, nama, harga). Nomor bukti otomatis. Saldo tunai tidak boleh minus	P0
F4	Buku Kas Umum	Dibuat otomatis dari transaksi, lengkap dengan jenis biaya a/b/c/d	P0
F5	Kuitansi	Cetak kuitansi dari transaksi, data penerima (NPWP/NIK) tersimpan dan dipakai ulang	P0
F6	Pajak	Hitung DPP, PPN, PPh 4(2), 21, 22, 23 otomatis. Buku pajak, rekap setor, input NTPN	P0
F7	Laporan bulanan	Matriks upah/bahan/alat/operasional, sisa tunai, cover, tanda tangan. Ekspor PDF dan Excel	P0
F8	Lampiran bukti	Unggah foto/scan nota ke transaksi	P0
F9	Honor panitia	Daftar penerima, jabatan, honor, PPh 21, tanda terima	P1
F10	Upah tukang	Daftar pekerja, absensi mingguan, HOK, upah, tanda tangan, PPh 4(2)	P1
F11	Inventaris	Dibuat dari rincian barang yang ditandai aset. Nomor BAST, kondisi	P1
F12	RPD dan realisasi	Rencana penggunaan dana per pekerjaan, bandingkan dengan realisasi, progres persen	P1
F13	Biaya manajemen	Pagu pengelolaan/perencanaan/pengawasan dan sisa per pos berdasarkan bobot	P1
F14	Penguncian periode	Bulan yang sudah dilaporkan tidak bisa diubah tanpa izin Admin	P0
F15	Jejak audit	Siapa, kapan, mengubah apa	P0
F16	Impor dari Excel lama	Memasukkan data Okt-Des 2026 yang sudah ada	P1
F17	Dashboard	Saldo bank, saldo tunai, realisasi vs anggaran, pajak belum disetor	P1
F18	Multi-sekolah	Satu sistem untuk banyak sekolah dengan data terpisah	P2
F19 Pengaturan sistem (P0 untuk pajak, P1 untuk lainnya). Admin mengelola jenis pajak, aturan tarif bertanggal, kategori biaya, format nomor bukti, dan alur persetujuan tanpa mengubah kode. Rinciannya di bagian 5.6 dan 6.6.
3.6 Kebutuhan non-fungsional
• Akurasi uang: tipe desimal, tidak memakai angka pecahan floating point. Pembulatan mengikuti aturan yang sama dengan Excel (2 desimal) dan terdokumentasi.
• Keamanan: login per pengguna, hak akses per peran, kata sandi ter-hash, opsional 2FA untuk Bendahara dan Admin.
• Ketersediaan: cadangan harian otomatis, bisa dipulihkan. Sistem dipakai jam kerja sehingga tidak butuh ketersediaan 24/7 yang mahal.
• Kinerja: halaman buku dengan ribuan baris terbuka di bawah 2 detik, laporan PDF di bawah 10 detik.
• Kemudahan: bisa dipakai bendahara non-teknis. Isian bergaya tabel, pintasan keyboard, bahasa Indonesia penuh.
• Jejak dan integritas: transaksi tidak dihapus permanen (soft delete atau pembalikan), perubahan tercatat.
• Portabilitas: semua data bisa diekspor ke Excel kapan saja agar tidak terkunci.
3.7 Pertanyaan terbuka (perlu keputusan Anda)
1.  Sistem untuk satu sekolah saja atau nanti dipakai banyak sekolah? Ini mempengaruhi desain sejak awal. Rancangan ini sudah menyiapkan tabel sekolah supaya bisa berkembang.
2.  Siapa saja yang akan login, dan apakah perlu akses dari HP?
3.  Apakah ada format laporan baku dari juknis yang harus persis diikuti (selain format Excel saat ini)?
4.  Aturan pajak final: PPN 11% atau 12% dengan DPP nilai lain, dan tarif PPh 21 honor panitia. Perlu konfirmasi dari konsultan pajak atau KPP.
5.  Hosting: server sekolah, VPS, atau cloud? Apakah data boleh di luar negeri?
6.  Siapa yang akan memelihara sistem setelah jadi (Anda sendiri, vendor, atau tim IT sekolah)?
4. Aturan Bisnis Inti
• BR-01 Nomor bukti otomatis berurutan per sekolah, program, dan tahun dengan format n/BK/tahun. Tidak boleh ada nomor ganda atau loncat tanpa alasan.
• BR-02 Penarikan tunai dari bank menghasilkan dua catatan sekaligus: keluar di bank, masuk di kas tunai, dengan kode CA.n yang sama.
• BR-03 Saldo bank dan saldo kas tunai tidak boleh negatif. Sistem menolak pengeluaran yang melebihi saldo.
• BR-04 Setiap pengeluaran wajib punya jenis biaya (a upah, b bahan, c alat, d operasional) dan, bila dari belanja tunai, minimal satu baris rincian barang. Total rincian harus sama dengan nilai transaksi.
• BR-05 Pajak dihitung dari tarif yang berlaku pada tanggal transaksi, jenis biaya, jenis penerima, dan status NPWP. Hasil hitung disimpan sebagai angka pada transaksi, tidak dihitung ulang diam-diam kalau tarif berubah.
• BR-06 Honor panitia terkena PPh 21 sesuai aturan yang diatur Admin, penerimaan upah dan tenaga ahli terkena PPh 4(2).
• BR-07 Total pengeluaran tidak boleh melebihi dana yang sudah cair. Tahap 2 hanya bisa dicatat setelah tahap 1 tercatat.
• BR-08 Setelah periode (bulan) dikunci, transaksi di dalamnya tidak bisa diubah. Koreksi dilakukan dengan transaksi pembalik pada bulan berjalan, atau membuka kunci oleh Admin dengan alasan tercatat.
• BR-09 Saldo awal bulan baru otomatis sama dengan saldo akhir bulan sebelumnya. Tidak ada input manual.
• BR-10 Kuitansi dan data bukti harus cocok dengan transaksi. Selisih ditandai merah.
• BR-11 Biaya manajemen dibatasi pagu per pos (bobot x pagu). Peringatan saat realisasi mendekati atau melewati pagu.
• BR-12 Barang yang ditandai aset otomatis muncul di inventaris dengan nilai perolehan jumlah x harga satuan.
• BR-13 Aturan pajak yang sudah dipakai transaksi tidak diedit. Perubahan tarif dilakukan dengan mengakhiri aturan lama dan membuat aturan baru dengan tanggal mulai.
• BR-14 Hasil hitung pajak boleh diganti manual oleh Bendahara, dengan alasan wajib diisi. Penggantian tercatat di audit dan ditandai di rekap pajak.
• BR-15 Bila tidak ada aturan yang cocok, atau ada lebih dari satu aturan cocok dengan prioritas sama, transaksi tidak bisa diposting sampai aturan dipilih atau diperbaiki.
• BR-16 Perubahan aturan tidak mengubah transaksi lama. Hitung ulang hanya lewat tindakan eksplisit pada periode yang masih terbuka.
5. Arsitektur Sistem
5.1 Gaya arsitektur
Modular monolith: satu aplikasi web, satu database, kode dipisah per modul. Untuk skala sekolah (puluhan pengguna, ribuan transaksi per tahun) ini paling murah, paling mudah dirawat, dan tetap bisa dipecah nanti kalau benar-benar perlu. Tidak perlu microservice.
Lapisan	Rekomendasi	Alasan	Alternatif
Aplikasi web	CodeIgniter 4 (PHP 8.2+)	Ringan, jalan di hosting PHP biasa, migrasi dan seeder bawaan, komunitas Indonesia besar	Laravel 11
Database	PostgreSQL 16	Tipe numeric akurat untuk uang, window function untuk saldo berjalan, constraint kuat	MySQL 8
Antrean tugas	Tabel antrean di database dan perintah spark lewat cron	Ekspor PDF/Excel besar tidak memblokir layar	Tanpa antrean di awal
File bukti	Penyimpanan lokal atau S3 kompatibel	Scan nota, lampiran	Cloudflare R2, MinIO
PDF	HTML ke PDF di server (DomPDF atau headless Chromium)	Tata letak cetak mirip format Excel	Library PDF khusus
Excel	PhpSpreadsheet	Ekspor dan impor	ExcelJS bila Node
Deploy	Docker Compose di VPS (Nginx, PHP-FPM, PostgreSQL)	Sederhana dan terulang	Layanan PaaS
Cadangan	pg_dump harian + salinan file ke tempat lain	Wajib untuk data keuangan	Snapshot VPS
Keputusan stack: CodeIgniter 4, Tailwind CSS v3, dan ikon Lucide. Prinsip desain di bawah tidak bergantung pada framework. Antarmuka dijelaskan di bagian 5.7.
5.2 Diagram komponen
  Browser (Bendahara, P2SP, Kepsek)
              |  HTTPS
  +-----------v------------------------------+
  |  Aplikasi Web (modular monolith)         |
  |  Auth & Peran | Master | Transaksi       |
  |  Pajak | Honor & Upah | Inventaris | RPD  |
  |  Laporan & Ekspor | Audit | Periode      |
  +-----+----------------+-------------------+
        |                |
  +-----v------+   +-----v--------+   +-----------+
  | PostgreSQL |   | Antrean tugas|-->| Penyimpan |
  | (data uang)|   | (PDF, Excel) |   | file bukti|
  +-----+------+   +--------------+   +-----------+
        |
  Cadangan harian (di luar server)
5.3 Prinsip desain
1.  Satu sumber kebenaran. Hanya tabel transactions dan rinciannya yang berisi angka uang. Buku Bank, BKT, BKU, laporan bulanan, buku pajak adalah kueri atas tabel itu, bukan salinan.
2.  Catatan uang tidak diubah diam-diam. Setelah diposting, koreksi lewat transaksi pembalik. Perubahan sebelum periode dikunci tetap tercatat di audit.
3.  Aturan pajak sebagai data. Tarif, dasar hitung, dan masa berlaku ada di tabel tax_rules, bukan di kode atau rumus sel.
4.  Penguncian periode. Setelah bulan ditutup, semua tulisan ke bulan itu ditolak di level aplikasi dan database.
5.  Hasil hitung disimpan. DPP dan pajak per transaksi disimpan, supaya laporan lama tidak berubah kalau tarif di masa depan berganti.
6.  Cetakan = templat. Tiap dokumen (BKU, kuitansi, laporan) punya satu templat cetak, sehingga mudah disesuaikan dengan format juknis.
7.  Siap multi-sekolah. Hampir semua tabel membawa program_id yang terhubung ke sekolah, dan semua kueri disaring per sekolah.
5.4 Modul aplikasi
Modul	Tanggung jawab
Identitas & Akses	Pengguna, peran, izin, log masuk
Master	Sekolah, program, pejabat, rekening, penerima/toko, pekerja, panitia
Buku Keuangan	Transaksi bank dan tunai, rincian barang, nomor bukti, saldo
Pajak	Mesin tarif, hitung pajak, buku pajak, rekap dan bukti setor
SDM Proyek	Honor panitia, absensi dan upah mingguan
Aset	Inventaris dan BAST
Perencanaan	RPD, pagu biaya manajemen, realisasi dan progres
Laporan	Laporan bulanan, cover, kuitansi, ekspor PDF/Excel
Kontrol	Periode, persetujuan, audit, cocokkan data
5.5 Keamanan dan operasional
• Peran dan izin per aksi (lihat, buat, setujui, kunci, ekspor). Bendahara tidak boleh menyetujui transaksinya sendiri bila ada Ketua P2SP.
• Kata sandi di-hash (bcrypt/argon2), sesi aman, pembatasan percobaan masuk, 2FA opsional.
• HTTPS wajib, file bukti tidak bisa diakses tanpa login, nama file diacak.
• Audit log tidak bisa diubah oleh pengguna biasa.
• Pemantauan sederhana: log galat, pemeriksaan kesehatan, peringatan bila cadangan gagal.
• Uji pemulihan cadangan minimal setiap kuartal.
5.6 Yang bisa diatur dan yang dikunci
Fleksibel pada aturan, ketat pada pencatatan uang.
Bisa diatur Admin lewat menu Pengaturan	Dikunci oleh sistem
Jenis pajak dan aturan tarif bertanggal	Transaksi posted tidak dihapus dan tidak diubah
Kategori biaya (a/b/c/d dan tambahan)	Saldo bank dan kas tunai tidak boleh minus
Format nomor bukti per jenis dokumen	Nomor bukti unik per program dan tahun
Alur persetujuan (cukup Bendahara, atau perlu Ketua P2SP)	Periode tertutup menolak tulisan
Pos dan bobot biaya manajemen	Audit log tidak bisa diubah pengguna
Templat cetak: judul, logo, kolom tanda tangan	Hasil hitung pajak yang tersimpan tidak berubah sendiri
Untuk hal yang bisa diatur, tiap pengaturan punya tanggal mulai berlaku dan riwayat perubahan, sehingga laporan lama tetap bisa dijelaskan.
5.7 Antarmuka dan komponen UI
Stack tampilan: CodeIgniter 4 (view dan View Cell), Tailwind CSS v3 (lewat CLI, bukan CDN), ikon Lucide (SVG inline), Alpine.js 3 untuk perilaku (modal, dropdown, picker), dan Floating UI untuk penempatan popover dan tooltip. Alpine.js dan Floating UI adalah tambahan di luar stack yang Anda sebut, karena komponen interaktif tidak bisa dibuat hanya dengan CSS. Bundling lewat npm script (esbuild), keluarannya public/assets/app.css dan app.js. Alternatifnya JavaScript murni dengan Web Components, tetapi lebih panjang dikerjakan.
Arah tampilan: tidak generik, mirip shadcn/ui
• Netral: skala zinc atau slate dengan satu warna aksen. Warna lewat CSS variable seperti shadcn (--background, --foreground, --muted, --border, --ring, --primary, --destructive), sehingga mode gelap tinggal mengganti nilainya.
• Border tipis 1px, nyaris tanpa bayangan, satu skala radius, tanpa gradasi, glow, efek kaca, atau emoji sebagai hiasan.
• Satu keluarga font (Inter atau Geist). Teks tabel kecil dan padat (13 sampai 14px). Semua angka uang rata kanan dengan tabular-nums, format Indonesia: Rp 1.234.567,00 dan 19 Des 2026.
• Fokus jelas (ring 2px), kontras minimal WCAG AA, semua komponen bisa dipakai dengan keyboard dan punya atribut aria yang benar.
• Ikon Lucide berukuran seragam: 16px di tombol dan tabel, 20px di navigasi.
• Teks antarmuka berbahasa Indonesia. Pesan galat menyebut tindakan, misalnya “Saldo kas tidak cukup. Tarik tunai dulu.”, bukan kode galat.
Komponen yang diminta
Komponen	Desktop	Mobile
Alert	Inline dengan varian info, sukses, peringatan, bahaya. Ikon, judul, isi, bisa ditutup	Sama
Toast	Menumpuk di kanan atas, hilang otomatis 5 detik (berhenti saat kursor di atasnya), bisa punya aksi “Batalkan”, aria-live	Muncul di atas, geser untuk menutup
Modal	Fokus terkunci di dalam, ESC dan klik latar menutup, scroll halaman dikunci, ukuran sm/md/lg	Otomatis menjadi bottom sheet
Bottom sheet	Tidak dipakai (diganti modal)	Bisa diseret: titik berhenti setengah dan penuh, geser ke bawah untuk menutup, tidak bentrok dengan scroll isi, ada pegangan di atas
Slide-over	Panel dari kanan lebar 420 sampai 640px untuk form dan detail	Layar penuh
Tabel data	Header lengket, urut kolom, atur kolom tampil, pagination dari server, baris total, kolom angka rata kanan	Otomatis menjadi daftar kartu: tiap baris satu kartu berisi 2 sampai 3 field utama dan aksi, sisanya dibuka dengan ketukan
Pilih banyak dan aksi massal	Checkbox per baris, “pilih semua di halaman ini” atau “semua hasil filter”, bar aksi melayang menunjukkan jumlah terpilih, konfirmasi untuk aksi berbahaya	Tekan lama masuk mode pilih, bar aksi di bawah layar
Dropdown dapat dicari	Ketik untuk menyaring, panah dan Enter, pencarian dari server dengan debounce (penerima, toko), opsi “Tambah baru”, mode multi-pilih dengan chip	Membuka bottom sheet dengan kolom cari
Dropdown menu	Menu aksi per baris, pintasan keyboard, item berbahaya berwarna merah	Bottom sheet
Tooltip	Muncul setelah 300 ms, tidak berisi aksi, penempatan otomatis	Ketuk untuk menampilkan, ketuk di luar untuk menutup
DatePicker	Ketik dd/mm/yyyy dengan masker atau pilih di kalender, Senin sebagai hari pertama, nama bulan Indonesia, batas min/max. Untuk transaksi, hanya tanggal di periode terbuka yang bisa dipilih	Bottom sheet
DateRange	Dua kalender berdampingan, preset (hari ini, minggu ini, bulan ini, bulan lalu, periode aktif), dua input mulai dan akhir	Satu kalender yang digulir vertikal di bottom sheet
TimePicker	Format 24 jam, langkah 5 atau 15 menit, kolom jam dan menit bisa digulir, bisa diketik	Bottom sheet
Input uang	Masker Rp 1.234.567, 2 desimal, nilai disimpan sebagai string (tidak dihitung dengan float di JavaScript), paste dibersihkan	Keyboard numerik
Lainnya	Button (primary, secondary, ghost, destructive, loading), Input, Textarea, Select, Checkbox, Radio, Switch, Badge status (draft, posted, tertutup), Tabs, Breadcrumb, Pagination, Skeleton, Empty state, Dialog konfirmasi (dengan kolom alasan untuk pembalikan dan penggantian pajak), Popover, Accordion, Progress (realisasi vs anggaran), Stat card, Dropzone unggah bukti (kamera di HP), Command palette (Ctrl+K), Stepper	Menyesuaikan
Komponen khusus aplikasi ini
• Editor rincian barang: baris yang bisa ditambah dengan Enter, total otomatis, kategori per baris.
• Panel pratinjau pajak: hasil TaxCalculator langsung terlihat saat mengisi transaksi.
• Lencana periode (terbuka atau tertutup) dan peringatan saat mengedit periode tertutup.
• Tabel buku (Buku Bank, BKT, BKU) dengan saldo berjalan dan baris total.
• Pemilih penerima yang menampilkan profil pajaknya (NPWP, jenis).
• Tampilan cetak (print CSS) untuk laporan bulanan dan kuitansi.
Prinsip implementasi
• Satu sumber data untuk tabel dan daftar kartu: server mengirim data sekali, dua tampilan memakai data yang sama dan CSS md: menukar tampilannya. Jangan menulis dua kali.
• Tiap komponen dibuat sebagai View Cell CI4 dan ditampilkan di satu halaman galeri (/ui) dengan semua keadaannya: normal, hover, fokus, nonaktif, galat, loading, kosong.
• Uji: keyboard dan pembaca layar, lebar layar 360px sampai 1440px, mode gelap.
Arahan membangun UI kit
Buat UI kit untuk aplikasi keuangan CodeIgniter 4 memakai Tailwind CSS v3, ikon Lucide,
Alpine.js 3, dan Floating UI. Gaya seperti shadcn/ui: netral, border tipis 1px, nyaris tanpa
bayangan, satu skala radius, token warna lewat CSS variable dengan mode gelap, tanpa gradasi,
glow, atau emoji hiasan. Angka uang rata kanan dengan tabular-nums.

Bangun, satu per satu, masing-masing sebagai View Cell dengan contoh di halaman /ui:
Alert, Toast, Modal, Bottom sheet yang bisa diseret, Slide-over, Tabel data (desktop) yang
otomatis menjadi daftar kartu (mobile), Checkbox banyak dengan bar aksi massal, Dropdown
yang bisa dicari (pencarian server, multi-pilih), Dropdown menu, Tooltip, DatePicker,
DateRange, TimePicker, Input uang, dan komponen dasar form.

Aturan: modal menjadi bottom sheet di bawah breakpoint md. Semua komponen bisa dipakai dengan
keyboard, punya atribut aria, dan fokus terkunci di modal. Jangan menambah library di luar
Alpine.js dan Floating UI tanpa bertanya. Setelah selesai tiap komponen, tunjukkan semua
keadaannya di halaman /ui dan daftar hal yang belum sempurna.
6. Desain Database
Basis data PostgreSQL. Nilai uang memakai numeric(18,2), jumlah barang numeric(14,3), id memakai bigint atau uuid, dan semua tabel punya created_at, updated_at.
6.1 Relasi utama
schools 1--* programs 1--* accounts (BANK, CASH)
programs 1--* fund_tranches
programs 1--* periods
accounts 1--* transactions 1--* transaction_items
transactions 1--* transaction_taxes *--1 tax_deposits
transactions *--1 payees
transaction_items 0..1--1 assets
programs 1--* workers / committee_members
work_weeks 1--* attendances / payroll_lines
programs 1--* rpd -- rpd_items
programs 1--* management_budget_lines
attachments, audit_logs: terhubung ke entitas mana pun
6.2 Daftar tabel
Identitas dan master
Tabel	Kolom penting	Catatan
schools	id, npsn (unik), name, address, kabupaten, provinsi, kota	Satu baris per sekolah
users	id, name, email (unik), password_hash, is_active	
school_users	school_id, user_id, role	Peran: admin, bendahara, ketua_p2sp, kepsek, perencana, pengawas, auditor
programs	id, school_id, name, fiscal_year, total_budget, status, start_date, end_date	Satu program revitalisasi per tahun
program_officials	program_id, role, name, nip, npwp	Kepsek, ketua P2SP, bendahara, perencana, pengawas, pelaksana
fund_tranches	program_id, tranche_no, percentage, planned_amount, received_amount, received_date	Tahap 1 = 70%, tahap 2 = 30%
accounts	program_id, type (BANK/CASH), name, bank_name, account_no, opening_balance, opening_date	Rekening bank dan kas tunai
payees	school_id, name, kind, nik, address, bank_account (status NPWP ada di payee_tax_profiles)	Toko, tukang, panitia, perencana, pengawas
periods	program_id, year, month, status (open/closed), closed_by, closed_at, reopen_reason	Penguncian bulan
document_sequences	program_id, doc_type, year, last_no	Penghitung nomor bukti, diambil dengan kunci baris
Transaksi inti
Tabel	Kolom penting	Catatan
transactions	id, program_id, account_id, period_id, txn_date, direction (IN/OUT), txn_type, category_code (a/b/c/d), doc_no, seq_no, description, amount, payee_id, transfer_group_id, reversal_of_id, status (draft/approved/posted), created_by, approved_by	Jantung sistem. txn_type: tranche_receipt, cash_withdrawal, expense, tax_payment, honorarium, payroll, adjustment, reversal
transaction_items	transaction_id, line_no, item_name, qty, unit, unit_price, line_total, is_asset, rpd_item_id	Rincian barang (qty x harga). Total baris harus sama dengan amount
transaction_taxes	transaction_id, tax_type, rule_id, base_amount, rate, tax_amount, deposit_id	Hasil hitung pajak yang disimpan
tax_rules	tax_type_id, conditions, method, rate, valid_from, valid_to, priority (lengkap di bagian 6.6)	Aturan per jenis pajak, bisa diatur Admin (lihat 6.6)
tax_deposits	program_id, tax_type, masa_pajak, amount, ntpn, billing_code, deposit_date	Bukti setor
attachments	entity_type, entity_id, file_path, mime, size, sha256, uploaded_by	Scan nota, kuitansi, bukti setor
Pendukung proyek
Tabel	Kolom penting
committee_members	program_id, name, position, rank_gol, nip, npwp, bank_account
honorariums	program_id, period_id, member_id, gross, pph21, net, transaction_id
workers	program_id, name, gender, residence (dalam/luar desa), role_code (M/T/P), daily_rate, nik
work_weeks	program_id, week_no, start_date, end_date, work_package
attendances	work_week_id, worker_id, work_date, hok
payroll_lines	work_week_id, worker_id, total_hok, gross, pph4_2, transaction_id
assets	program_id, acquired_date, bast_no, name, brand, spec, qty, unit, unit_price, condition, transaction_item_id
rpd dan rpd_items	rpd_no, tranche_id; item: code, parent_id, description, volume, unit, unit_price, amount
management_budget_lines	program_id, section (pengelolaan/perencanaan/pengawasan), code, description, weight, ceiling_amount
audit_logs	user_id, entity, entity_id, action, before (jsonb), after (jsonb), created_at, ip
6.3 Constraint dan indeks
• UNIQUE (program_id, account_id, doc_no) pada transactions agar nomor bukti tidak ganda per rekening (kode CA.n dipakai bersama sisi bank dan sisi kas).
• CHECK (amount > 0) dan CHECK (direction IN ('IN','OUT')).
• Indeks gabungan (account_id, txn_date, seq_no) untuk saldo berjalan dan (program_id, period_id, category_code) untuk laporan bulanan.
• Penarikan tunai: dua baris transactions memakai transfer_group_id yang sama (keluar di bank, masuk di kas tunai).
• Larangan saldo minus: saat posting, kunci baris accounts (SELECT ... FOR UPDATE), hitung saldo, tolak bila negatif.
• Larangan menulis ke periode tertutup: pemeriksaan di aplikasi, diperkuat trigger database.
• Tidak ada DELETE pada transaksi yang sudah posted. Pakai transaksi pembalik (reversal_of_id).
6.4 Cara buku diturunkan dari data
Saldo berjalan Buku Bank atau BKT:
SELECT t.txn_date, t.doc_no, t.description,
  CASE WHEN t.direction='IN'  THEN t.amount END AS masuk,
  CASE WHEN t.direction='OUT' THEN t.amount END AS keluar,
  a.opening_balance + SUM(CASE WHEN t.direction='IN' THEN t.amount ELSE -t.amount END)
    OVER (PARTITION BY t.account_id ORDER BY t.txn_date, t.seq_no, t.id) AS saldo
FROM transactions t JOIN accounts a ON a.id = t.account_id
WHERE t.account_id = :account AND t.status = 'posted'
ORDER BY t.txn_date, t.seq_no, t.id;
Laporan bulanan (matriks upah/bahan/alat/operasional):
SELECT category_code, SUM(amount) AS jumlah
FROM transactions
WHERE program_id = :p AND period_id = :period
  AND direction = 'OUT' AND txn_type IN ('expense','payroll','honorarium')
  AND status = 'posted'
GROUP BY category_code;
6.5 Contoh hitung pajak (mengikuti rumus di Excel)
Belanja bahan Rp 2.975.000 (harga sudah termasuk PPN), penerima ber-NPWP:
• DPP = 100/111 x 2.975.000 = 2.680.180,18
• PPN = 11/111 x 2.975.000 = 294.819,82
• PPh 22 = 1,5% x DPP = 40.202,70
Semua angka dibulatkan 2 desimal pada tiap langkah, sama seperti ROUND(...,2) di Excel, agar hasil sistem identik dengan hasil Excel saat uji banding.
6.6 Mesin pajak yang bisa diatur
Pajak dibagi tiga lapis: jenis pajak (master), aturan (kapan dan bagaimana menghitung), dan hasil hitung (disimpan per transaksi). Menambah jenis pajak atau mengganti tarif hanya mengubah data, bukan kode.
Tabel
Tabel	Kolom penting	Fungsi
tax_types	code (PPN, PPH21, PPH22, PPH23, PPH4_2), name, kind (dipotong atau ditambahkan), deposit_group, is_active	Daftar jenis pajak. Jenis baru cukup ditambah barisnya
tax_rules	tax_type_id, name, conditions (jsonb), method, rate, factor, price_includes_tax, rounding, min_amount (berlaku bila nilai lebih besar dari ini), valid_from, valid_to, priority, is_active, needs_confirmation, source_note, confirmed_by, confirmed_at	Satu baris = satu aturan. source_note memuat dasar hukum atau konfirmasi konsultan
tax_rule_tiers	rule_id, from_amount, to_amount, rate	Hanya untuk metode bertingkat
payee_tax_profiles	payee_id, has_npwp, business_type, default_tax_types, exempt_reason	Profil pajak penerima, dipakai untuk mengusulkan pajak otomatis
transaction_taxes	transaction_id, tax_type_id, rule_id, rule_snapshot (jsonb), base_amount, rate, tax_amount, is_overridden, override_reason, overridden_by, deposit_id	Hasil hitung disimpan lengkap dengan salinan aturan yang dipakai
Kondisi aturan disimpan sebagai jsonb sederhana, misalnya:
{"category": ["b","c","d"], "payee_has_npwp": true, "payee_kind": ["toko"], "min_amount": 0}
Metode hitung yang tersedia. Sengaja dibatasi pada metode yang sudah teruji, bukan rumus bebas.
Metode	Rumus	Contoh pemakaian
extract_from_inclusive	pajak = tarif / (100 + tarif) x harga	PPN dari harga termasuk pajak (11/111)
percent_of_gross	pajak = tarif x bruto	PPh 4(2) upah 3,5%, PPh 23
percent_of_dpp	pajak = tarif x DPP	PPh 22 1,5%
dpp_nilai_lain	pajak = tarif x faktor x DPP	PPN dengan DPP nilai lain (bila berlaku)
tiered	tarif per lapisan dari tax_rule_tiers	PPh 21 bila memakai tarif bertingkat
fixed	nominal tetap	Bea meterai
Urutan hitung per transaksi
1.  Ambil kategori biaya, penerima (status NPWP, jenis), nilai, dan tanggal transaksi.
2.  Untuk tiap jenis pajak aktif, cari aturan yang is_active, berlaku pada tanggal itu, dan kondisinya cocok.
3.  Bila ada lebih dari satu, ambil priority tertinggi. Bila seri, transaksi berhenti dan Bendahara diminta memilih (BR-15).
4.  Hitung DPP lebih dulu bila ada aturan PPN, lalu pajak lain dari DPP atau bruto sesuai metode. Bulatkan sesuai rounding aturan (default 2 desimal).
5.  Simpan hasil beserta salinan aturan (rule_snapshot).
6.  Tampilkan hasil ke Bendahara. Bila perlu diganti, isi alasan (BR-14).
Isi aturan awal. Semuanya dari bab 2.3, ditandai perlu konfirmasi sampai ada confirmed_by.
Aturan	Jenis	Kondisi	Metode	Tarif
PPN harga termasuk pajak	PPN	Belanja dari penyedia yang memungut PPN	extract_from_inclusive	11%
PPh 22 ber-NPWP	PPh 22	Kategori b, c, d, penerima ber-NPWP	percent_of_dpp	1,5%
PPh 22 tanpa NPWP	PPh 22	Kategori b, c, d, tanpa NPWP	percent_of_dpp	3%
PPh 4(2) upah dan tenaga ahli	PPh 4(2)	Kategori a, perencana, pengawas, ber-NPWP	percent_of_gross	3,5% (tanpa NPWP 6%)
PPh 23 sewa, katering, percetakan	PPh 23	Sewa alat, katering pekerja, percetakan massal	percent_of_gross	2% (tanpa NPWP 4%)
PPh 21 honor panitia	PPh 21	Honor panitia	percent_of_gross	15% (sesuai file, perlu dicek)
PPN 12% DPP nilai lain	PPN	Tidak aktif, disiapkan bila berlaku	dpp_nilai_lain	12%, faktor 11/12
Alur Admin mengubah atau menambah aturan
1.  Buka Pengaturan, Pajak, lalu pilih jenis pajak. Salin aturan yang ada atau buat baru.
2.  Isi kondisi, metode, tarif, dan tanggal mulai.
3.  Gunakan pratinjau hitung: ketik contoh nilai, misalnya Rp 2.975.000, lalu lihat DPP, PPN, dan PPh sebelum disimpan.
4.  Isi source_note dan siapa yang mengonfirmasi, lalu aktifkan.
5.  Aturan lama otomatis berakhir sehari sebelum tanggal mulai aturan baru. Aturan yang sudah dipakai transaksi tidak diedit (BR-13).
Pengujian aturan. Setiap aturan awal punya kasus uji dengan hasil dari Excel (nilai masuk, DPP, PPN, PPh yang diharapkan). Aturan baru yang diaktifkan Admin wajib lolos pratinjau, dan sistem menolak aturan yang saling tumpang tindih tanpa prioritas berbeda.
6.7 Skema siap pakai (migrasi dan seed)
Skema di bab 6 sudah dibuat sebagai kode dan diuji pada PostgreSQL 16 dengan CodeIgniter 4.7. Isi paket revitalisasi-db.zip:
• 6 migrasi: 33 tabel, 4 view (v_ledger, v_monthly_cost, v_tax_summary, v_management_budget), 4 trigger, 20 aturan CHECK.
• Seeder dari data SMK Negeri 2 Pekalongan: 1 penerimaan tahap 1, 9 penarikan tunai, 60 belanja tunai dengan 129 rincian barang, 56 baris pajak, 18 penerima, 6 anggota panitia.
• TaxCalculator: mesin pajak yang membaca aturan dari tabel tax_rules.
• Perintah php spark rev:verify: 42 dari 42 uji lulus.
Yang dicocokkan dengan Excel: saldo bank dan kas tunai akhir November dan Desember, total belanja Rp 826.238.750, total per kategori (upah, bahan, alat, operasional), dan pajak 12 bukti di PAJAK-NOV/DES sampai Rp 0,01. Uji aturan database memeriksa bahwa transaksi posted tidak bisa diubah atau dihapus, periode tertutup menolak tulisan, saldo tidak bisa minus, dan total rincian harus sama dengan nilai transaksi.
Perbedaan kecil dari tabel di 6.2:
• Nomor bukti unik per (program_id, account_id, doc_no), karena kode CA.n dipakai bersama sisi bank dan sisi kas.
• Kategori biaya ada di tingkat rincian dan di tabel cost_categories (bisa diatur Admin).
• Status NPWP dan golongan PPh 21 ada di payee_tax_profiles.
• Ada tabel management_budget_sections untuk total per seksi biaya manajemen.
Asumsi yang perlu Anda dan konsultan pajak konfirmasi (rinciannya di README paket): ambang Rp 2.000.000 untuk PPN dan PPh 22 yang disimpulkan dari data Excel, PPh 4(2) upah yang tidak dipotong di Excel, dan tarif PPN 12%. Semua aturan pajak bertanda needs_confirmation.
7. Pemetaan dari Excel Lama
Sheet Excel	Menjadi di sistem
INPUT DATA	schools, programs, program_officials, tax_rules
BUKU BANK	Laporan dari transactions rekening BANK
BKT	Laporan dari transactions rekening CASH + transaction_items
BKU	Laporan gabungan bank dan tunai dengan kolom jenis biaya
KWITANSI	Cetakan dari transactions + payees
PAJAK-NOV/DES, Buku Pajak	Laporan dari transaction_taxes
Bukti Setor Pajak	tax_deposits
HONOR PANITIA	committee_members + honorariums
UPAH TK, ABSENSI	workers, work_weeks, attendances, payroll_lines
Buku Inventaris	assets
RPD / rpd ok	rpd, rpd_items
Pembiayaan Manajemen	management_budget_lines
LAP. KEU BULANAN, COVER	Laporan bulanan dari transactions per period
8. Peta Jalan Pengembangan
Waktu adalah perkiraan kasar untuk satu pengembang yang dibantu AI, dan harus dikonfirmasi setelah fase 0.
Fase	Isi	Perkiraan	Selesai bila
0. Penemuan	Konfirmasi aturan pajak, format juknis, daftar pengguna, kumpulkan contoh data nyata	1 minggu	Pertanyaan terbuka di 3.7 terjawab, contoh data tersedia
1. Fondasi	Proyek, autentikasi, peran, master data (sekolah, program, rekening, penerima), audit log	1-2 minggu	Bisa login per peran dan mengelola master
2. Inti keuangan	Buku Bank, BKT dengan rincian barang, nomor bukti, saldo, lampiran, BKU otomatis	2-3 minggu	Data November cocok dengan Excel sampai rupiah terakhir
3. Pajak dan laporan	Mesin pajak, buku pajak, bukti setor, kuitansi, laporan bulanan PDF/Excel, penguncian periode	2-3 minggu	Laporan bulanan sama dengan Excel dan siap tanda tangan
4. Pendukung	Honor, upah dan absensi, inventaris, RPD, biaya manajemen, dashboard	2-3 minggu	Semua sheet Excel punya padanan
5. Migrasi dan peluncuran	Impor Okt-Des 2026, pelatihan bendahara, paralel dengan Excel satu bulan	1-2 minggu	Satu bulan berjalan tanpa selisih
6. Pengembangan lanjutan	Multi-sekolah, notifikasi, aplikasi HP	menyesuaikan	Sesuai kebutuhan
9. Strategi Pengujian dan Migrasi
• Uji acuan dari Excel (golden test). Ambil data November dan Desember dari file Excel. Masukkan ke sistem lewat impor, lalu pastikan saldo bank, saldo kas tunai, total tiap jenis biaya, dan semua angka pajak sama persis dengan Excel. Selisih sekecil apa pun harus dijelaskan.
• Uji aturan bisnis. Setiap aturan BR-01 sampai BR-12 punya minimal satu uji otomatis (saldo minus ditolak, periode tertutup ditolak, nomor bukti tidak ganda, dan seterusnya).
• Uji pembulatan. Kumpulan kasus pajak dengan hasil yang sudah diketahui dari Excel.
• Uji izin. Tiap peran hanya bisa melakukan aksi yang diizinkan.
• Impor bertahap. Buat alat impor yang membaca file Excel, menampilkan pratinjau dan daftar masalah (misalnya baris #REF!), baru menyimpan setelah disetujui pengguna. Jangan menebak data yang rusak.
• Jalan paralel. Satu bulan penuh sistem dan Excel dipakai bersamaan, lalu dibandingkan sebelum Excel dipensiunkan.
10. Paket Arahan untuk Membangun Sistem
Bagian ini bisa disalin ke AI pembantu pemrograman (misalnya Claude Code) atau diberikan ke pengembang. Mulai dari arahan induk, lalu jalankan arahan per fase satu per satu. Jangan minta semuanya sekaligus.
10.1 Arahan induk
PERAN
Kamu adalah insinyur perangkat lunak senior yang membangun sistem manajemen
keuangan Program Revitalisasi Satuan Pendidikan untuk bendahara sekolah di
Indonesia. Bahasa antarmuka: Indonesia. Bahasa kode dan nama tabel: Inggris.

KONTEKS
Sistem menggantikan workbook Excel berisi Buku Bank, Buku Kas Tunai (BKT),
Buku Kas Umum (BKU), kuitansi, pajak, honor panitia, upah tukang, inventaris,
RPD, dan laporan keuangan bulanan. Baca dokumen "Rancangan Sistem Keuangan
Program Revitalisasi Sekolah" sebagai spesifikasi: PRD (bab 3), aturan bisnis
(bab 4), arsitektur (bab 5), database (bab 6), pemetaan Excel (bab 7).

STACK
CodeIgniter 4.7 (PHP 8.2+), PostgreSQL 16, Tailwind CSS v3, Alpine.js 3, Lucide, Docker Compose, PHPUnit.
(Ganti bila diputuskan lain.)

ATURAN YANG TIDAK BOLEH DILANGGAR
1. Satu sumber kebenaran: angka uang hanya di tabel transactions dan
   rinciannya. Buku dan laporan dibuat dari kueri, bukan disalin.
2. Uang memakai numeric(18,2). Dilarang memakai float.
3. Pembulatan 2 desimal di setiap langkah, sama seperti ROUND(x,2) di Excel.
4. Tarif pajak berasal dari tabel tax_rules, bukan nilai tertulis di kode.
5. Transaksi posted tidak dihapus atau diubah. Koreksi lewat transaksi pembalik.
6. Periode tertutup menolak semua tulisan.
7. Setiap perubahan data penting masuk audit_logs.
8. Semua kueri disaring per program/sekolah dan per peran pengguna.
9. Setiap fitur harus disertai uji otomatis. Jangan menandai selesai tanpa
   uji yang lulus.

CARA KERJA
- Kerjakan satu fase saja per sesi. Sebelum menulis kode, tulis rencana
  singkat dan daftar file yang akan dibuat.
- Jika ada aturan pajak atau format laporan yang tidak jelas, JANGAN menebak.
  Tanyakan, atau buat sebagai konfigurasi dan tandai TODO yang terlihat.
- Setelah selesai, laporkan: apa yang dibuat, cara menjalankan, hasil uji,
  dan hal yang belum pasti.
10.2 Arahan per fase
Fase 1: Fondasi
Buat kerangka proyek sesuai arahan induk. Lakukan:
1. Docker Compose (app, PostgreSQL, antrean), konfigurasi lingkungan, CI uji.
2. Pakai migrasi dan seeder dari paket revitalisasi-db (bab 6.7), jangan ditulis ulang. Tabel awal: schools, users, school_users, programs, program_officials,
   accounts, payees, periods, document_sequences, audit_logs.
3. Autentikasi, peran (admin, bendahara, ketua_p2sp, kepsek, perencana,
   pengawas, auditor) dan kebijakan akses.
4. Halaman CRUD master data memakai komponen UI dari bab 5.7.
5. Pencatat audit otomatis untuk model yang ditandai.
Terima bila: setiap peran hanya melihat menu yang diizinkan, uji izin lulus,
perubahan master tercatat di audit_logs.
Fase 2: Inti keuangan
Bangun modul Buku Keuangan:
1. Migrasi transactions, transaction_items, fund_tranches, attachments.
2. Layanan PostTransaction: validasi saldo tidak minus, periode terbuka,
   total rincian sama dengan amount, nomor bukti otomatis n/BK/tahun dengan
   kunci baris pada document_sequences.
3. Penarikan tunai membuat dua transaksi dengan transfer_group_id yang sama.
4. Halaman Buku Bank, BKT (dengan rincian barang yang bisa dibuka) dan BKU
   sebagai laporan dengan saldo berjalan (window function).
5. Unggah lampiran bukti ke transaksi.
Uji: kasus saldo minus, nomor ganda, periode tertutup, pembalikan.
Terima bila: data November dari Excel (diimpor manual lewat seeder) memberi
saldo bank dan saldo tunai identik dengan Excel.
Fase 3: Pajak dan laporan
Bangun modul Pajak dan Laporan:
1. Migrasi tax_types, tax_rules, tax_rule_tiers, payee_tax_profiles, transaction_taxes, tax_deposits (lihat bab 6.6). Isi tax_rules awal dari
   bab 2.3 dokumen, semuanya bertanda "perlu konfirmasi".
2. Layanan TaxCalculator berbasis aturan (metode: extract_from_inclusive, percent_of_gross, percent_of_dpp, dpp_nilai_lain, tiered, fixed; pilih aturan berdasarkan kondisi, tanggal, dan prioritas; simpan rule_snapshot): input transaksi, jenis biaya, status NPWP penerima;
   keluaran DPP, PPN, PPh sesuai aturan yang berlaku pada txn_date.
3. Buku pajak, rekap pajak belum disetor, input bukti setor (NTPN).
4. Kuitansi dan laporan keuangan bulanan (PDF dan Excel) dengan cover dan
   kolom tanda tangan dari program_officials.
5. Penutupan periode dengan peringatan bila ada transaksi draft atau selisih.
Uji: kumpulan kasus pajak dengan hasil dari Excel, pembulatan, perubahan
tarif berdasarkan tanggal, periode tertutup.
Terima bila: laporan November sama dengan sheet LAP. KEU BULANAN.
Fase 4: Pendukung
Bangun honor panitia (PPh 21), pekerja dan absensi mingguan (HOK, upah,
PPh 4 ayat 2), inventaris otomatis dari rincian barang bertanda aset,
RPD dan realisasi, pagu biaya manajemen per bobot, serta dashboard (saldo
bank, saldo tunai, realisasi vs anggaran, pajak belum disetor).
Setiap pembayaran honor atau upah harus membuat transaksi di buku keuangan,
bukan angka terpisah.
Fase 5: Migrasi
Buat alat impor Excel: baca BKU_BKT_LB.xlsx, tampilkan pratinjau baris yang
akan dibuat, tandai baris bermasalah (#REF!, saldo tidak cocok, nomor bukti
ganda, tanggal kosong), dan hanya simpan setelah pengguna menyetujui.
Tulis laporan rekonsiliasi: saldo akhir per bulan di sistem vs di Excel.
10.3 Daftar periksa mutu sebelum rilis
• Saldo bank, saldo tunai, dan total laporan cocok dengan Excel untuk Okt, Nov, Des.
• Semua uji otomatis lulus, termasuk uji izin dan periode tertutup.
• Cadangan dan pemulihan sudah diuji sekali.
• Cetakan sudah diperiksa oleh bendahara dan Ketua P2SP.
• Aturan pajak sudah dikonfirmasi tertulis oleh konsultan atau KPP.
• Pengguna sudah dilatih dan ada panduan satu halaman.
11. Risiko Utama
Risiko	Dampak	Penanganan
Aturan pajak berubah atau salah tafsir	Salah hitung, temuan pemeriksa	Tarif sebagai data berbasis tanggal, konfirmasi tertulis di fase 0
Format laporan tidak sesuai juknis	Laporan ditolak	Minta contoh resmi di fase 0, templat cetak mudah diubah
Data Excel lama rusak (#REF!, tercampur sekolah lain)	Impor salah	Impor dengan pratinjau, jangan tebak, laporan rekonsiliasi
Pengguna enggan pindah dari Excel	Sistem tidak dipakai	Tampilan tabel mirip Excel, jalan paralel satu bulan, ekspor Excel selalu tersedia
Satu pengembang saja	Tergantung satu orang	Dokumentasi, uji otomatis, kode standar
Kehilangan data	Fatal untuk data keuangan	Cadangan harian di luar server dan uji pemulihan
12. Langkah Berikutnya
1.  Jawab enam pertanyaan terbuka di bagian 3.7.
2.  Kirim contoh dokumen resmi (format laporan dari juknis, contoh kuitansi, bukti setor).
3.  Putuskan tempat hosting. Stack sudah dipilih: CodeIgniter 4, Tailwind CSS v3, Lucide.
4.  Mulai fase 1 dengan arahan induk dan arahan fase 1 di atas.