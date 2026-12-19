<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<h1>BUKU PEMBANTU PAJAK</h1>
<h2><?= esc($periodLabel) ?></h2>

<table class="meta">
    <tr><td style="width: 16%;">Nama Sekolah</td><td>: <strong><?= esc($school['name']) ?></strong></td><td style="width: 16%;">Program</td><td>: <?= esc($program['name']) ?></td></tr>
    <tr><td>NPSN</td><td>: <?= esc($school['npsn']) ?></td><td>Kabupaten / Provinsi</td><td>: <?= esc($school['kabupaten']) ?> / <?= esc($school['provinsi']) ?></td></tr>
</table>

<table class="grid">
    <thead>
        <tr>
            <th style="width: 3%;">No</th>
            <th style="width: 9%;">No. Bukti</th>
            <th style="width: 8%;">Tanggal</th>
            <th>Uraian / Toko</th>
            <th style="width: 9%;">Kuitansi</th>
            <th style="width: 9%;">DPP</th>
            <th style="width: 8%;">PPN</th>
            <th style="width: 8%;">PPh 22</th>
            <th style="width: 8%;">PPh 4(2)</th>
            <th style="width: 7%;">PPh 23</th>
            <th style="width: 7%;">PPh 21</th>
            <th style="width: 9%;">Terima Toko</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $t = ['gross' => '0.00', 'dpp' => '0.00', 'PPN' => '0.00', 'PPH22' => '0.00', 'PPH4_2' => '0.00', 'PPH23' => '0.00', 'PPH21' => '0.00', 'net' => '0.00'];
        foreach ($taxBook as $i => $r):
            $t['gross']  = bcadd($t['gross'], $r['gross_amount'], 2);
            $t['dpp']    = bcadd($t['dpp'], $r['dpp'], 2);
            $t['PPN']    = bcadd($t['PPN'], $r['PPN'], 2);
            $t['PPH22']  = bcadd($t['PPH22'], $r['PPH22'], 2);
            $t['PPH4_2'] = bcadd($t['PPH4_2'], $r['PPH4_2'], 2);
            $t['PPH23']  = bcadd($t['PPH23'], $r['PPH23'], 2);
            $t['PPH21']  = bcadd($t['PPH21'], $r['PPH21'], 2);
            $t['net']    = bcadd($t['net'], $r['net_payee'], 2);
        ?>
            <tr>
                <td class="center"><?= $i + 1 ?></td>
                <td class="center"><?= esc($r['doc_no']) ?></td>
                <td class="center"><?= esc(tgl_indo($r['txn_date'])) ?></td>
                <td><?= esc($r['description']) ?><?= ! empty($r['payee_name']) ? ' (' . esc($r['payee_name']) . ')' : '' ?></td>
                <td class="num"><?= rupiah($r['gross_amount'], false) ?></td>
                <td class="num"><?= rupiah($r['dpp'], false) ?></td>
                <td class="num"><?= bccomp($r['PPN'], '0', 2) > 0 ? rupiah($r['PPN'], false) : '-' ?></td>
                <td class="num"><?= bccomp($r['PPH22'], '0', 2) > 0 ? rupiah($r['PPH22'], false) : '-' ?></td>
                <td class="num"><?= bccomp($r['PPH4_2'], '0', 2) > 0 ? rupiah($r['PPH4_2'], false) : '-' ?></td>
                <td class="num"><?= bccomp($r['PPH23'], '0', 2) > 0 ? rupiah($r['PPH23'], false) : '-' ?></td>
                <td class="num"><?= bccomp($r['PPH21'], '0', 2) > 0 ? rupiah($r['PPH21'], false) : '-' ?></td>
                <td class="num bold"><?= rupiah($r['net_payee'], false) ?></td>
            </tr>
        <?php endforeach ?>
        <tr class="bold" style="background: #f1f5f9;">
            <td colspan="4" class="center">TOTAL PAJAK</td>
            <td class="num"><?= rupiah($t['gross'], false) ?></td>
            <td class="num"><?= rupiah($t['dpp'], false) ?></td>
            <td class="num"><?= rupiah($t['PPN'], false) ?></td>
            <td class="num"><?= rupiah($t['PPH22'], false) ?></td>
            <td class="num"><?= rupiah($t['PPH4_2'], false) ?></td>
            <td class="num"><?= rupiah($t['PPH23'], false) ?></td>
            <td class="num"><?= rupiah($t['PPH21'], false) ?></td>
            <td class="num"><?= rupiah($t['net'], false) ?></td>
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
