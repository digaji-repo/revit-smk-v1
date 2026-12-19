<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<h1>BUKU KAS TUNAI (BKT)</h1>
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
            <th style="width: 9%;">Tanggal</th>
            <th style="width: 11%;">No. Bukti</th>
            <th>Uraian / Rincian Barang</th>
            <th style="width: 13%;">Penerimaan (Rp)</th>
            <th style="width: 13%;">Pengeluaran (Rp)</th>
            <th style="width: 13%;">Saldo (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td></td><td></td><td></td><td class="bold">Saldo Awal Kas Tunai</td><td></td><td></td>
            <td class="num bold"><?= rupiah($cashOpening, false) ?></td>
        </tr>
        <?php
        $sumIn = '0.00'; $sumOut = '0.00';
        foreach ($cashLedger as $i => $r):
            if ($r['masuk'] !== null) $sumIn = bcadd($sumIn, (string) $r['masuk'], 2);
            if ($r['keluar'] !== null) $sumOut = bcadd($sumOut, (string) $r['keluar'], 2);
            $items = $itemsByTxn[(int) $r['id']] ?? [];
        ?>
            <tr class="bold">
                <td class="center"><?= $i + 1 ?></td>
                <td class="center"><?= esc(tgl_indo($r['txn_date'])) ?></td>
                <td class="center"><?= esc($r['doc_no'] ?: '-') ?></td>
                <td><?= esc($r['description']) ?></td>
                <td class="num"><?= $r['masuk'] !== null ? rupiah($r['masuk'], false) : '' ?></td>
                <td class="num"><?= $r['keluar'] !== null ? rupiah($r['keluar'], false) : '' ?></td>
                <td class="num"><?= rupiah($r['saldo'], false) ?></td>
            </tr>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td></td><td></td><td></td>
                    <td class="subitem">
                        <?= esc(rtrim(rtrim((string) $it['qty'], '0'), '.')) ?> <?= esc($it['unit'] ?: '') ?> <?= esc($it['item_name']) ?>
                        @ <?= rupiah($it['unit_price'], false) ?> = <?= rupiah($it['line_total'], false) ?>
                    </td>
                    <td></td><td></td><td></td>
                </tr>
            <?php endforeach ?>
        <?php endforeach ?>
        <tr class="bold" style="background: #f1f5f9;">
            <td colspan="4" class="center">JUMLAH / SALDO AKHIR KAS TUNAI</td>
            <td class="num"><?= rupiah($sumIn, false) ?></td>
            <td class="num"><?= rupiah($sumOut, false) ?></td>
            <td class="num"><?= rupiah($cashClosing, false) ?></td>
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
