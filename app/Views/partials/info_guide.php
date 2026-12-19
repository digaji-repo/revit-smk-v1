<?php
/**
 * Tombol ikon 'i' berbentuk kotak di sebelah kiri filter dropdown yang membuka Slide-Over panduan praktis.
 *
 * @var string $guideKey 'bank'|'bkt'|'bku'|'pajak'|'bulanan'
 */
$guides = [
    'bank' => [
        'title'    => 'Panduan Buku Bank',
        'subtitle' => 'Alur dana masuk rekening sekolah & penarikan tunai ke kas',
        'summary'  => 'Buku Bank mencatat seluruh dana revitalisasi yang masuk ke rekening bank sekolah (dari Direktorat PSMP) dan setiap penarikan tunai ke kas bendahara. Saldo bank berjalan otomatis.',
        'actions'  => [
            ['label' => 'Catat Dana Masuk', 'desc' => 'Dipakai saat dana bantuan cair ke rekening bank (Tahap 1 = 70%, Tahap 2 = 30%). Saldo bank langsung bertambah dan status tahap dana berubah menjadi Cair. Tahap 2 baru dapat dicatat setelah Tahap 1 cair.'],
            ['label' => 'Tarik Tunai (CA)', 'desc' => 'Dipakai saat bendahara mengambil uang tunai dari bank untuk belanja. Sistem otomatis membuat 2 catatan sekaligus: Keluar di Buku Bank dan Masuk di BKT dengan kode CA.n yang sama (tidak perlu input ulang di BKT).'],
            ['label' => 'Klik No. Bukti', 'desc' => 'Membuka Slide-Over detail transaksi, unggah/pratinjau bukti slip bank, atau membuat transaksi pembalik jika ada kesalahan input.'],
            ['label' => 'Pratinjau / PDF / Excel', 'desc' => 'Melihat pratinjau cetak di modal atau mengunduh Buku Bank dalam format PDF dan Excel (.xlsx) lengkap dengan tanda tangan 3 pejabat.'],
        ],
        'flow'  => 'Dana Masuk (Buku Bank) → Tarik Tunai CA.n (otomatis masuk BKT) → Belanja Tunai (BKT) → Otomatis tampil di BKU & Laporan Bulanan.',
        'rules' => [
            'Saldo bank tidak boleh negatif (sistem otomatis menolak penarikan melebihi saldo).',
            'Transaksi berstatus Posted tidak bisa diedit atau dihapus; koreksi dilakukan lewat tombol Balik Transaksi di panel detail.',
            'Pastikan periode bulan pada tanggal transaksi masih berstatus Terbuka.',
        ],
    ],
    'bkt' => [
        'title'    => 'Panduan Buku Kas Tunai (BKT)',
        'subtitle' => 'Pencatatan belanja tunai harian, rincian barang, dan pajak otomatis',
        'summary'  => 'BKT mencatat setiap pengeluaran tunai bendahara beserta rincian barang (jumlah × harga satuan), kategori biaya (a/b/c/d), bukti nota, dan perhitungan pajak otomatis.',
        'actions'  => [
            ['label' => 'Catat Belanja Tunai', 'desc' => 'Membuka modal input belanja tunai. Isi tanggal, penerima/toko (menentukan tarif NPWP), uraian, dan minimal 1 baris rincian barang. Nomor bukti (n/BK/tahun) diterbitkan otomatis.'],
            ['label' => 'Centang "Aset" pada Rincian', 'desc' => 'Barang yang dicentang Aset (misal meja, kursi, lemari, peralatan) otomatis masuk ke Buku Inventaris setelah transaksi diposting.'],
            ['label' => 'Pratinjau Pajak & Modal Bertingkat', 'desc' => 'Panel kanan menghitung DPP, PPN, dan PPh secara real-time. Klik "Pratinjau (Modal Bertingkat)" untuk mengecek ulang rincian & pajak sebelum klik Simpan & Posting.'],
            ['label' => 'Simpan & Posting vs Simpan Draft', 'desc' => 'Simpan & Posting langsung mengurangi saldo kas dan memperbarui BKU, Kuitansi, Buku Pajak, serta Laporan Bulanan. Simpan Draft menyimpan sementara tanpa mengurangi saldo (untuk persetujuan Ketua P2SP).'],
            ['label' => 'Ikon Mata / Ikon Kuitansi', 'desc' => 'Ikon mata membuka Slide-Over detail transaksi & lampiran; ikon kuitansi langsung membuka pratinjau cetak Kuitansi.'],
        ],
        'flow'  => 'Tarik Tunai di Buku Bank → Catat Belanja di BKT (input sekali) → Otomatis masuk BKU, Kuitansi, Buku Pajak, Inventaris (jika aset), dan Laporan Bulanan.',
        'rules' => [
            'Saldo kas tunai tidak boleh negatif. Bila saldo tidak cukup, lakukan Tarik Tunai (CA) terlebih dahulu di Buku Bank.',
            'Total seluruh baris rincian barang otomatis menjadi nilai transaksi dan wajib sama persis.',
            'Penggantian pajak manual (override) diperbolehkan dengan alasan wajib diisi.',
        ],
    ],
    'bku' => [
        'title'    => 'Panduan Buku Kas Umum (BKU)',
        'subtitle' => 'Rekap gabungan otomatis Bank & Kas + Berita Acara Penutupan Kas',
        'summary'  => 'BKU menggabungkan penerimaan dan pengeluaran program secara kronologis lengkap dengan klasifikasi jenis biaya (a Upah, b Bahan, c Alat, d Operasional). Semua angka terbentuk otomatis — tidak perlu diketik ulang.',
        'actions'  => [
            ['label' => 'Filter Periode', 'desc' => 'Memilih bulan tertentu untuk melihat mutasi BKU dan posisi penutupan kas pada akhir bulan tersebut.'],
            ['label' => '4 Kartu Kategori (a/b/c/d)', 'desc' => 'Menampilkan total realisasi Upah, Bahan, Alat, dan Operasional secara otomatis dari rincian barang di BKT.'],
            ['label' => 'Rekonsiliasi Penutupan Kas', 'desc' => 'Kotak di bawah tabel memastikan Saldo BKU = Saldo Bank + Saldo Kas Tunai dengan Selisih Rp 0,00 (siap untuk Berita Acara Penutupan Kas).'],
            ['label' => 'Pratinjau / PDF / Excel', 'desc' => 'Mencetak atau mengunduh BKU lengkap dengan tabel Berita Acara Penutupan Kas & blok tanda tangan 3 pejabat.'],
            ['label' => 'Laporan Bulanan', 'desc' => 'Pintasan langsung ke halaman Laporan Keuangan Bulanan untuk periode yang sama.'],
        ],
        'flow'  => 'Buku Bank + BKT → Otomatis tersusun menjadi BKU → Rekonsiliasi Saldo BKU = Bank + Tunai.',
        'rules' => [
            'Tidak ada input langsung di BKU. Untuk menambah transaksi, gunakan Buku Bank (dana masuk/tarik tunai) atau BKT (belanja tunai).',
            'Klik No. Bukti pada baris mana pun untuk membuka detail transaksi di Slide-Over.',
        ],
    ],
    'pajak' => [
        'title'    => 'Panduan Buku Pembantu Pajak',
        'subtitle' => 'Rekap DPP, PPN, PPh, Terima Toko, dan status penyetoran NTPN',
        'summary'  => 'Buku Pajak menampilkan seluruh pajak (PPN, PPh 22, PPh 4(2), PPh 23, PPh 21) yang dihitung otomatis oleh mesin pajak saat transaksi BKT diposting, beserta nilai bersih yang diterima toko.',
        'actions'  => [
            ['label' => 'Kartu Ringkasan per Jenis Pajak', 'desc' => 'Menunjukkan total potongan masing-masing jenis pajak serta nominal yang masih belum disetor ke kas negara.'],
            ['label' => 'Bukti Setor & NTPN', 'desc' => 'Membuka halaman penyetoran pajak untuk memilih transaksi pajak belum setor, mencatat Kode Billing & nomor NTPN, dan menandainya Disetor.'],
            ['label' => 'Kolom Terima Toko', 'desc' => 'Menunjukkan nilai kuitansi dikurangi total pajak yang dipotong — memudahkan bendahara saat menyerahkan pembayaran bersih ke toko.'],
            ['label' => 'Pratinjau / PDF / Excel', 'desc' => 'Mencetak atau mengunduh Buku Pembantu Pajak per bulan atau seluruh periode lengkap dengan total dan tanda tangan.'],
        ],
        'flow'  => 'Belanja di BKT → TaxCalculator hitung pajak otomatis (simpan snapshot) → Tampil di Buku Pajak → Catat Kode Billing & NTPN di Bukti Setor.',
        'rules' => [
            'Tarif pajak diatur di menu Pengaturan → Aturan Pajak (oleh Admin) tanpa mengubah kode.',
            'Hasil hitung pajak pada transaksi lama tidak akan berubah meski tarif masa depan diubah.',
            'Satu nomor NTPN / Bukti Setor hanya untuk satu jenis pajak yang sama (misal PPN saja atau PPh 22 saja).',
        ],
    ],
    'bulanan' => [
        'title'    => 'Panduan Laporan Keuangan Bulanan',
        'subtitle' => 'Matriks pengeluaran resmi, Cover, PDF, dan Excel 6-Sheet',
        'summary'  => 'Menyajikan laporan pertanggungjawaban bulanan lengkap dalam format matriks Penerimaan vs Pengeluaran (Upah, Bahan, Alat, Operasional), saldo awal & akhir Bank/Tunai, serta pejabat penandatangan.',
        'actions'  => [
            ['label' => 'Filter Periode', 'desc' => 'Memilih bulan laporan yang ingin dilihat, dicetak, atau diekspor.'],
            ['label' => 'Pratinjau', 'desc' => 'Membuka pratinjau format cetak resmi A4 Landscape langsung di Modal Bertingkat sebelum dicetak.'],
            ['label' => 'PDF', 'desc' => 'Mengunduh Laporan Keuangan Bulanan format PDF siap cetak dan ditandatangani Kepala Sekolah, Ketua P2SP, dan Bendahara.'],
            ['label' => 'Excel (.xlsx)', 'desc' => 'Mengunduh 1 workbook Excel lengkap berisi 6 sheet sekaligus: COVER, BUKU BANK, BKT, BKU, LAP. KEU BULANAN, dan BUKU PAJAK.'],
        ],
        'flow'  => 'Input di Buku Bank & BKT → Cek kecocokan di Laporan Bulanan → Ekspor PDF/Excel → Kunci bulan di menu Periode & Kunci Bulan.',
        'rules' => [
            'Saldo awal bulan baru otomatis diambil dari saldo akhir bulan sebelumnya (tidak diketik manual).',
            'Nama & NIP pejabat penandatangan dapat diperbarui kapan saja di menu Master → Sekolah & Program.',
            'Kunci periode bulan setelah laporan disetujui agar transaksi bulan tersebut terlindungi dari perubahan.',
        ],
    ],
];

$g     = $guides[$guideKey] ?? $guides['bank'];
$tplId = 'info-guide-tpl-' . $guideKey;
?>
<button type="button"
        @click="$store.detailDrawer.openTemplate('<?= esc($g['title'], 'js') ?>', '<?= esc($g['subtitle'], 'js') ?>', '<?= esc($tplId, 'js') ?>')"
        title="Panduan & informasi halaman ini"
        aria-label="<?= esc($g['title'], 'attr') ?>"
        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-border bg-secondary/70 text-foreground hover:bg-accent transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
    <?= lucide('info', 16) ?>
</button>

<template id="<?= esc($tplId, 'attr') ?>">
    <div class="space-y-5 text-xs leading-relaxed">
        <!-- Ringkasan Fungsi -->
        <div class="rounded-lg border border-primary/25 bg-primary/5 p-3.5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-primary mb-1">Fungsi Menu Ini</p>
            <p class="text-foreground"><?= esc($g['summary']) ?></p>
        </div>

        <!-- Penjelasan Tombol & Aksi -->
        <div class="space-y-2.5">
            <h4 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Penjelasan Tombol &amp; Fitur</h4>
            <div class="space-y-2">
                <?php foreach ($g['actions'] as $act): ?>
                    <div class="rounded-md border border-border bg-card p-3">
                        <div class="font-semibold text-foreground mb-0.5"><?= esc($act['label']) ?></div>
                        <p class="text-muted-foreground"><?= esc($act['desc']) ?></p>
                    </div>
                <?php endforeach ?>
            </div>
        </div>

        <!-- Alur Otomatis -->
        <div class="rounded-md border border-border bg-muted/30 p-3.5 space-y-1">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-foreground">Alur Data Otomatis</p>
            <p class="text-muted-foreground"><?= esc($g['flow']) ?></p>
        </div>

        <!-- Aturan Penting -->
        <div class="space-y-2">
            <h4 class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Hal Penting yang Dijaga Sistem</h4>
            <ul class="space-y-1.5 text-muted-foreground list-disc pl-4">
                <?php foreach ($g['rules'] as $rule): ?>
                    <li><?= esc($rule) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    </div>
</template>
