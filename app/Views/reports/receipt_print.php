<?= $this->extend('layouts/print') ?>
<?= $this->section('content') ?>

<div style="border: 1.5px solid #111; padding: 14px 18px; max-width: 720px; margin: 0 auto;">
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
        <tr>
            <td style="width: 65%;">
                <div style="font-size: 13px; font-weight: bold; text-transform: uppercase;"><?= esc($school['name']) ?></div>
                <div style="font-size: 10px;"><?= esc($program['name']) ?> · NPSN: <?= esc($school['npsn']) ?></div>
                <div style="font-size: 10px;"><?= esc($school['kabupaten']) ?>, <?= esc($school['provinsi']) ?></div>
            </td>
            <td style="width: 35%; text-align: right; vertical-align: top;">
                <div style="font-size: 14px; font-weight: bold; letter-spacing: 1px;">KUITANSI</div>
                <div style="font-size: 10px; margin-top: 3px;">No. Bukti: <strong><?= esc($txn['doc_no']) ?></strong></div>
                <div style="font-size: 10px;">Tanggal: <?= esc(tgl_indo($txn['txn_date'], true)) ?></div>
            </td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse; border-top: 1px solid #333; padding-top: 8px; margin-top: 6px;">
        <tr>
            <td style="width: 28%; padding: 5px 4px;">Sudah terima dari</td>
            <td style="width: 2%; padding: 5px 2px;">:</td>
            <td style="padding: 5px 4px;"><strong>Bendahara P2SP <?= esc($school['name']) ?></strong></td>
        </tr>
        <tr>
            <td style="padding: 5px 4px;">Uang sejumlah</td>
            <td style="padding: 5px 2px;">:</td>
            <td style="padding: 5px 4px; background: #f1f5f9; font-style: italic; font-weight: bold;">
                <?= esc(terbilang($txn['amount'])) ?> Rupiah
            </td>
        </tr>
        <tr>
            <td style="padding: 5px 4px; vertical-align: top;">Untuk pembayaran</td>
            <td style="padding: 5px 2px; vertical-align: top;">:</td>
            <td style="padding: 5px 4px;"><?= esc($txn['description']) ?></td>
        </tr>
        <tr>
            <td style="padding: 5px 4px;">Penerima / Toko</td>
            <td style="padding: 5px 2px;">:</td>
            <td style="padding: 5px 4px;">
                <?= esc($txn['payee_name'] ?: '-') ?>
                <?php if (! empty($txn['payee_npwp'])): ?> · NPWP: <?= esc($txn['payee_npwp']) ?><?php endif ?>
                <?php if (! empty($txn['payee_nik'])): ?> · NIK: <?= esc($txn['payee_nik']) ?><?php endif ?>
            </td>
        </tr>
    </table>

    <?php if ($items !== []): ?>
        <table class="grid" style="margin-top: 10px;">
            <thead>
                <tr><th style="width: 6%;">No</th><th>Rincian Barang / Jasa</th><th style="width: 14%;">Jumlah</th><th style="width: 18%;">Harga Satuan</th><th style="width: 20%;">Total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $it): ?>
                    <tr>
                        <td class="center"><?= $i + 1 ?></td>
                        <td><?= esc($it['item_name']) ?></td>
                        <td class="num"><?= esc(rtrim(rtrim((string) $it['qty'], '0'), '.')) ?> <?= esc($it['unit'] ?: '') ?></td>
                        <td class="num"><?= rupiah($it['unit_price'], false) ?></td>
                        <td class="num"><?= rupiah($it['line_total'], false) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>

    <table style="width: 100%; margin-top: 10px; border-collapse: collapse;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div style="border: 1.5px solid #111; display: inline-block; padding: 6px 14px; font-size: 13px; font-weight: bold;">
                    <?= rupiah($txn['amount']) ?>
                </div>
            </td>
            <td style="width: 45%; vertical-align: top;">
                <?php if ($taxes !== []): ?>
                    <table class="grid" style="margin-top: 0;">
                        <?php foreach ($taxes as $tx): ?>
                            <tr>
                                <td><?= esc($tx['tax_code']) ?> (<?= esc((string) $tx['rate']) ?>%)</td>
                                <td class="num"><?= rupiah($tx['tax_amount'], false) ?></td>
                            </tr>
                        <?php endforeach ?>
                        <tr class="bold">
                            <td>Terima Bersih Toko</td>
                            <td class="num"><?= rupiah($netPayee, false) ?></td>
                        </tr>
                    </table>
                <?php endif ?>
            </td>
        </tr>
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
                Setuju Dibayar,<br>Ketua P2SP
                <div class="sign-space"></div>
                <strong><?= esc($officials['ketua_p2sp']['name'] ?? '_____________________') ?></strong><br>
                NIP. <?= esc($officials['ketua_p2sp']['nip'] ?? '-') ?>
            </td>
            <td>
                <?= esc($school['signature_city'] ?: $school['kabupaten']) ?>, <?= esc(tgl_indo($txn['txn_date'], true)) ?><br>
                Yang Menerima,
                <div class="sign-space"></div>
                <strong><?= esc($txn['owner_name'] ?: ($txn['payee_name'] ?: '_____________________')) ?></strong>
            </td>
        </tr>
    </table>
</div>

<?= $this->endSection() ?>
