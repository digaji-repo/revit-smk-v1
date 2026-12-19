<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Daftar Kuitansi</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Kuitansi dicetak langsung dari transaksi belanja tunai, lengkap dengan terbilang, pajak, dan tanda tangan.</p>
        </div>
        <form method="get">
            <select name="period_id" onchange="this.form.submit()" class="form-select h-9 text-xs w-44">
                <option value="">Semua Periode</option>
                <?php foreach ($periods as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int) $periodId === (int) $p['id'] ? 'selected' : '' ?>>
                        <?= nama_bulan((int) $p['month']) ?> <?= (int) $p['year'] ?>
                    </option>
                <?php endforeach ?>
            </select>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-28">No. Bukti</th>
                        <th class="w-28">Tanggal</th>
                        <th>Uraian Pembayaran</th>
                        <th>Penerima</th>
                        <th class="text-right">Jumlah (Rp)</th>
                        <th class="w-48">Aksi & Pratinjau</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): $tid = (int) $r['id']; ?>
                        <tr>
                            <td class="font-medium tabular-nums">
                                <button type="button"
                                        @click="$store.detailDrawer.openUrl('<?= site_url('transaksi/' . $tid . '/drawer') ?>', 'Detail <?= esc($r['doc_no'], 'js') ?>', '<?= esc(tgl_indo($r['txn_date'], true), 'js') ?>')"
                                        class="underline decoration-dotted hover:decoration-solid">
                                    <?= esc($r['doc_no']) ?>
                                </button>
                            </td>
                            <td class="tabular-nums"><?= esc(tgl_indo($r['txn_date'])) ?></td>
                            <td><?= esc($r['description']) ?></td>
                            <td class="text-xs"><?= esc($r['payee_name'] ?: '-') ?></td>
                            <td class="num font-medium"><?= rupiah($r['amount'], false) ?></td>
                            <td class="whitespace-nowrap space-x-1">
                                <button type="button"
                                        @click="$store.previewModal.openIframe('Pratinjau Kuitansi <?= esc($r['doc_no'], 'js') ?>', '<?= site_url('kuitansi/' . $tid) ?>')"
                                        class="btn btn-outline btn-sm h-7 text-xs"><?= lucide('eye', 13) ?> Pratinjau</button>
                                <a href="<?= site_url('kuitansi/' . $tid . '/pdf') ?>" target="_blank" class="btn btn-secondary btn-sm h-7 text-xs">PDF</a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="6" class="py-10 text-center text-muted-foreground">Belum ada kuitansi.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
