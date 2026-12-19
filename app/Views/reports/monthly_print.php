<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<h1>LAPORAN KEUANGAN BULANAN</h1>
<h2>BULAN: <?= strtoupper(nama_bulan((int) $period['month'])) ?> <?= (int) $period['year'] ?></h2>

<table class="meta">
    <tr><td style="width: 18%;">Nama Sekolah</td><td>: <strong><?= esc($school['name']) ?></strong></td><td style="width: 18%;">Program</td><td>: <?= esc($program['name']) ?></td></tr>
    <tr><td>NPSN</td><td>: <?= esc($school['npsn']) ?></td><td>Pagu Anggaran</td><td>: <?= rupiah($program['total_budget']) ?></td></tr>
    <tr><td>Kabupaten / Provinsi</td><td>: <?= esc($school['kabupaten']) ?> / <?= esc($school['provinsi']) ?></td><td>Sumber Dana</td><td>: <?= esc($program['funding_source'] ?: 'Direktorat PSMP') ?></td></tr>
</table>

<table class="grid">
    <thead>
        <tr>
            <th rowspan="2" style="width: 3%;">No</th>
            <th rowspan="2" style="width: 9%;">Tanggal</th>
            <th rowspan="2">Uraian / Rincian Barang</th>
            <th rowspan="2" style="width: 10%;">No. Bukti</th>
            <th colspan="2">Penerimaan</th>
            <th colspan="4">Pengeluaran</th>
        </tr>
        <tr>
            <th style="width: 10%;">Dir. PSMP</th>
            <th style="width: 10%;">Penarikan Bank</th>
            <th style="width: 9%;">Upah (a)</th>
            <th style="width: 9%;">Bahan (b)</th>
            <th style="width: 9%;">Alat (c)</th>
            <th style="width: 9%;">Operasional (d)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($txns as $i => $t):
            $items = $itemsByTxn[(int) $t['id']] ?? [];
            $psmp  = $t['txn_type'] === 'tranche_receipt' ? rupiah($t['amount'], false) : '';
            $ca    = $t['txn_type'] === 'cash_withdrawal' ? rupiah($t['amount'], false) : '';
        ?>
            <tr class="bold">
                <td class="center"><?= $i + 1 ?></td>
                <td class="center"><?= esc(tgl_indo($t['txn_date'])) ?></td>
                <td><?= esc($t['description']) ?></td>
                <td class="center"><?= esc($t['doc_no'] ?: '-') ?></td>
                <td class="num"><?= $psmp ?></td>
                <td class="num"><?= $ca ?></td>
                <td></td><td></td><td></td><td></td>
            </tr>
            <?php foreach ($items as $it):
                $c = $it['cat_code'] ?? '';
            ?>
                <tr>
                    <td></td><td></td>
                    <td class="subitem"><?= esc(rtrim(rtrim((string) $it['qty'], '0'), '.')) ?> <?= esc($it['unit'] ?: '') ?> <?= esc($it['item_name']) ?></td>
                    <td></td><td></td><td></td>
                    <td class="num"><?= $c === 'a' ? rupiah($it['line_total'], false) : '' ?></td>
                    <td class="num"><?= $c === 'b' ? rupiah($it['line_total'], false) : '' ?></td>
                    <td class="num"><?= $c === 'c' ? rupiah($it['line_total'], false) : '' ?></td>
                    <td class="num"><?= $c === 'd' ? rupiah($it['line_total'], false) : '' ?></td>
                </tr>
            <?php endforeach ?>
        <?php endforeach ?>
        <tr class="bold" style="background: #f1f5f9;">
            <td colspan="6" class="center">JUMLAH PENGELUARAN PER KATEGORI</td>
            <td class="num"><?= rupiah($catTotals['a'], false) ?></td>
            <td class="num"><?= rupiah($catTotals['b'], false) ?></td>
            <td class="num"><?= rupiah($catTotals['c'], false) ?></td>
            <td class="num"><?= rupiah($catTotals['d'], false) ?></td>
        </tr>
    </tbody>
</table>

<table style="width: 50%; margin-top: 12px; border-collapse: collapse;" class="grid">
    <tr><td class="bold">Total Pengeluaran Bulan Ini</td><td class="num bold"><?= rupiah($totalExpense) ?></td></tr>
    <tr><td>Saldo Bank Akhir Bulan</td><td class="num"><?= rupiah($bankClosing) ?></td></tr>
    <tr><td>Saldo Kas Tunai Akhir Bulan</td><td class="num"><?= rupiah($cashClosing) ?></td></tr>
    <tr class="bold"><td>Total Saldo BKU (Bank + Tunai)</td><td class="num"><?= rupiah($bkuClosing) ?></td></tr>
</table>

<table class="sign-table">
    <tr>
        <td>
            Mengetahui,<br>Kepala <?= esc($school['name']) ?>
            <div class="sign-space"></div>
            <strong><?= esc($officials['kepala_sekolah']['name'] ?? '_____________________') ?></strong><br>
            NIP. <?= esc($officials['kepala_sekolah']['nip'] ?? '-') ?>
        </td>
        <td>
            Ketua P2SP<br><?= esc($school['name']) ?>
            <div class="sign-space"></div>
            <strong><?= esc($officials['ketua_p2sp']['name'] ?? '_____________________') ?></strong><br>
            NIP. <?= esc($officials['ketua_p2sp']['nip'] ?? '-') ?>
        </td>
        <td>
            <?= esc($school['signature_city'] ?: $school['kabupaten']) ?>, <?= esc(tgl_indo($endDate, true)) ?><br>
            Bendahara P2SP
            <div class="sign-space"></div>
            <strong><?= esc($officials['bendahara']['name'] ?? '_____________________') ?></strong><br>
            NIP. <?= esc($officials['bendahara']['nip'] ?? '-') ?>
        </td>
    </tr>
</table>

<?= $this->endSection() ?>
