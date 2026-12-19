<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<h1>DAFTAR TANDA TERIMA HONOR / INSENTIF PANITIA P2SP</h1>
<h2>BULAN: <?= $period ? strtoupper(nama_bulan((int) $period['month'])) . ' ' . $period['year'] : '-' ?></h2>

<table class="meta">
    <tr><td style="width: 16%;">Nama Sekolah</td><td>: <strong><?= esc($school['name']) ?></strong></td></tr>
    <tr><td>NPSN</td><td>: <?= esc($school['npsn']) ?></td></tr>
    <tr><td>Kabupaten / Provinsi</td><td>: <?= esc($school['kabupaten']) ?> / <?= esc($school['provinsi']) ?></td></tr>
</table>

<table class="grid">
    <thead>
        <tr>
            <th style="width: 4%;">No</th>
            <th>Nama / NIP</th>
            <th>Jabatan dalam Panitia</th>
            <th>Pangkat / Gol.</th>
            <th style="width: 13%;">Jumlah (Rp)</th>
            <th style="width: 12%;">PPh 21 (Rp)</th>
            <th style="width: 13%;">Jumlah Diterima (Rp)</th>
            <th style="width: 16%;">Tanda Tangan</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $tG = '0.00'; $tP = '0.00'; $tN = '0.00';
        foreach ($rows as $i => $r):
            $tG = bcadd($tG, (string) $r['gross'], 2);
            $tP = bcadd($tP, (string) $r['tax_amount'], 2);
            $tN = bcadd($tN, (string) $r['net'], 2);
        ?>
            <tr>
                <td class="center"><?= $i + 1 ?></td>
                <td><strong><?= esc($r['name']) ?></strong><br><span style="font-size: 9px;"><?= esc($r['nip'] ? 'NIP. ' . $r['nip'] : '') ?></span></td>
                <td><?= esc($r['position']) ?></td>
                <td><?= esc($r['rank_gol'] ?: '-') ?></td>
                <td class="num"><?= rupiah($r['gross'], false) ?></td>
                <td class="num"><?= rupiah($r['tax_amount'], false) ?></td>
                <td class="num bold"><?= rupiah($r['net'], false) ?></td>
                <td style="height: 28px;"><?= $i + 1 ?>.</td>
            </tr>
        <?php endforeach ?>
        <tr class="bold" style="background: #f1f5f9;">
            <td colspan="4" class="center">JUMLAH</td>
            <td class="num"><?= rupiah($tG, false) ?></td>
            <td class="num"><?= rupiah($tP, false) ?></td>
            <td class="num"><?= rupiah($tN, false) ?></td>
            <td></td>
        </tr>
    </tbody>
</table>

<table class="sign-table">
    <tr>
        <td>Mengetahui,<br>Kepala <?= esc($school['name']) ?><div class="sign-space"></div><strong><?= esc($officials['kepala_sekolah']['name'] ?? '________________') ?></strong><br>NIP. <?= esc($officials['kepala_sekolah']['nip'] ?? '-') ?></td>
        <td>Ketua P2SP<br><?= esc($school['name']) ?><div class="sign-space"></div><strong><?= esc($officials['ketua_p2sp']['name'] ?? '________________') ?></strong><br>NIP. <?= esc($officials['ketua_p2sp']['nip'] ?? '-') ?></td>
        <td><?= esc($school['signature_city'] ?: $school['kabupaten']) ?>, <?= esc(tgl_indo(date('Y-m-d'), true)) ?><br>Bendahara P2SP<div class="sign-space"></div><strong><?= esc($officials['bendahara']['name'] ?? '________________') ?></strong><br>NIP. <?= esc($officials['bendahara']['nip'] ?? '-') ?></td>
    </tr>
</table>

<?= $this->endSection() ?>
