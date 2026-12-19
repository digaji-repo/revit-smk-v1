<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<h1>BUKU KAS UMUM (BKU)</h1>
<h2><?= esc($periodLabel) ?></h2>

<table class="meta">
    <tr><td style="width: 16%;">Nama Sekolah</td><td>: <strong><?= esc($school['name']) ?></strong></td><td style="width: 16%;">Program</td><td>: <?= esc($program['name']) ?></td></tr>
    <tr><td>NPSN</td><td>: <?= esc($school['npsn']) ?></td><td>Pagu Anggaran</td><td>: <?= rupiah($program['total_budget']) ?></td></tr>
    <tr><td>Kabupaten / Provinsi</td><td>: <?= esc($school['kabupaten']) ?> / <?= esc($school['provinsi']) ?></td><td>Sumber Dana</td><td>: <?= esc($program['funding_source'] ?: 'Direktorat PSMP') ?></td></tr>
</table>

<table class="grid">
    <thead>
        <tr>
            <th style="width: 4%;">No</th>
            <th style="width: 10%;">Tanggal</th>
            <th style="width: 12%;">No. Bukti</th>
            <th style="width: 12%;">Jenis Biaya</th>
            <th>Uraian</th>
            <th style="width: 14%;">Penerimaan (Rp)</th>
            <th style="width: 14%;">Pengeluaran (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $sumIn = '0.00'; $sumOut = '0.00';
        foreach ($bkuRows as $i => $r):
            $isIn = $r['direction'] === 'IN';
            if ($isIn) $sumIn = bcadd($sumIn, (string) $r['amount'], 2);
            else $sumOut = bcadd($sumOut, (string) $r['amount'], 2);
            $jenis = ! empty($r['cat_code']) ? ($r['cat_code'] . ' · ' . $r['cat_name']) : $r['txn_type'];
        ?>
            <tr>
                <td class="center"><?= $i + 1 ?></td>
                <td class="center"><?= esc(tgl_indo($r['txn_date'])) ?></td>
                <td class="center"><?= esc($r['doc_no'] ?: '-') ?></td>
                <td class="center"><?= esc($jenis) ?></td>
                <td><?= esc($r['description']) ?></td>
                <td class="num"><?= $isIn ? rupiah($r['amount'], false) : '' ?></td>
                <td class="num"><?= ! $isIn ? rupiah($r['amount'], false) : '' ?></td>
            </tr>
        <?php endforeach ?>
        <tr class="bold" style="background: #f1f5f9;">
            <td colspan="5" class="center">TOTAL MUTASI BKU</td>
            <td class="num"><?= rupiah($sumIn, false) ?></td>
            <td class="num"><?= rupiah($sumOut, false) ?></td>
        </tr>
    </tbody>
</table>

<!-- Berita Acara Penutupan Kas & Rekap Kategori -->
<table style="width: 100%; margin-top: 12px; border-collapse: collapse;">
    <tr>
        <td style="width: 50%; vertical-align: top; padding-right: 8px;">
            <table class="grid" style="margin-top: 0;">
                <thead><tr><th colspan="2">Berita Acara Posisi Penutupan Kas</th></tr></thead>
                <tr><td>Saldo Buku Kas Umum (Bank + Tunai)</td><td class="num bold"><?= rupiah($bkuClosing) ?></td></tr>
                <tr><td>Saldo Kas Tunai (BKT)</td><td class="num"><?= rupiah($cashClosing) ?></td></tr>
                <tr><td>Saldo Bank</td><td class="num"><?= rupiah($bankClosing) ?></td></tr>
                <tr class="bold"><td>Selisih</td><td class="num"><?= rupiah('0') ?></td></tr>
            </table>
        </td>
        <td style="width: 50%; vertical-align: top; padding-left: 8px;">
            <table class="grid" style="margin-top: 0;">
                <thead><tr><th colspan="2">Rekap Pengeluaran per Kategori Biaya</th></tr></thead>
                <tr><td>a. Upah Tenaga Kerja</td><td class="num"><?= rupiah($catTotals['a']) ?></td></tr>
                <tr><td>b. Bahan Material</td><td class="num"><?= rupiah($catTotals['b']) ?></td></tr>
                <tr><td>c. Alat Konstruksi</td><td class="num"><?= rupiah($catTotals['c']) ?></td></tr>
                <tr><td>d. Operasional</td><td class="num"><?= rupiah($catTotals['d']) ?></td></tr>
            </table>
        </td>
    </tr>
</table>

<table class="sign-table">
    <tr>
        <td>Mengetahui,<br>Kepala <?= esc($school['name']) ?><div class="sign-space"></div><strong><?= esc($officials['kepala_sekolah']['name'] ?? '________________') ?></strong><br>NIP. <?= esc($officials['kepala_sekolah']['nip'] ?? '-') ?></td>
        <td>Ketua P2SP<br><?= esc($school['name']) ?><div class="sign-space"></div><strong><?= esc($officials['ketua_p2sp']['name'] ?? '________________') ?></strong><br>NIP. <?= esc($officials['ketua_p2sp']['nip'] ?? '-') ?></td>
        <td><?= esc($school['signature_city'] ?: $school['kabupaten']) ?>, <?= esc(tgl_indo($endDate, true)) ?><br>Bendahara P2SP<div class="sign-space"></div><strong><?= esc($officials['bendahara']['name'] ?? '________________') ?></strong><br>NIP. <?= esc($officials['bendahara']['nip'] ?? '-') ?></td>
    </tr>
</table>

<?= $this->endSection() ?>
