<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<h1>BUKU BANK</h1>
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
            <th>Uraian</th>
            <th style="width: 14%;">Penerimaan (Rp)</th>
            <th style="width: 14%;">Pengeluaran (Rp)</th>
            <th style="width: 14%;">Saldo Bank (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td></td><td></td><td></td><td class="bold">Saldo Awal</td><td></td><td></td>
            <td class="num bold"><?= rupiah($bankOpening, false) ?></td>
        </tr>
        <?php
        $sumIn = '0.00'; $sumOut = '0.00';
        foreach ($bankLedger as $i => $r):
            if ($r['masuk'] !== null) $sumIn = bcadd($sumIn, (string) $r['masuk'], 2);
            if ($r['keluar'] !== null) $sumOut = bcadd($sumOut, (string) $r['keluar'], 2);
        ?>
            <tr>
                <td class="center"><?= $i + 1 ?></td>
                <td class="center"><?= esc(tgl_indo($r['txn_date'])) ?></td>
                <td class="center"><?= esc($r['doc_no'] ?: '-') ?></td>
                <td><?= esc($r['description']) ?></td>
                <td class="num"><?= $r['masuk'] !== null ? rupiah($r['masuk'], false) : '' ?></td>
                <td class="num"><?= $r['keluar'] !== null ? rupiah($r['keluar'], false) : '' ?></td>
                <td class="num bold"><?= rupiah($r['saldo'], false) ?></td>
            </tr>
        <?php endforeach ?>
        <tr class="bold" style="background: #f1f5f9;">
            <td colspan="4" class="center">JUMLAH / SALDO AKHIR BANK</td>
            <td class="num"><?= rupiah($sumIn, false) ?></td>
            <td class="num"><?= rupiah($sumOut, false) ?></td>
            <td class="num"><?= rupiah($bankClosing, false) ?></td>
        </tr>
    </tbody>
</table>

<table class="sign-table">
    <tr>
        <td>Mengetahui,<br>Kepala <?= esc($school['name']) ?><div class="sign-space"></div><strong><?= esc($officials['kepala_sekolah']['name'] ?? '________________') ?></strong><br>NIP. <?= esc($officials['kepala_sekolah']['nip'] ?? '-') ?></td>
        <td>Ketua P2SP<br><?= esc($school['name']) ?><div class="sign-space"></div><strong><?= esc($officials['ketua_p2sp']['name'] ?? '________________') ?></strong><br>NIP. <?= esc($officials['ketua_p2sp']['nip'] ?? '-') ?></td>
        <td><?= esc($school['signature_city'] ?: $school['kabupaten']) ?>, <?= esc(tgl_indo($endDate, true)) ?><br>Bendahara P2SP<div class="sign-space"></div><strong><?= esc($officials['bendahara']['name'] ?? '________________') ?></strong><br>NIP. <?= esc($officials['bendahara']['nip'] ?? '-') ?></td>
    </tr>
</table>

<?= $this->endSection() ?>
