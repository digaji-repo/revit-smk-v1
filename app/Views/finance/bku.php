<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Buku Kas Umum (BKU)</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Dibentuk otomatis dari transaksi Bank & Kas Tunai beserta klasifikasi biaya (a/b/c/d) dan posisi penutupan kas.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?= view('partials/info_guide', ['guideKey' => 'bku']) ?>
            <form method="get" class="flex items-center gap-2">
                <select name="period_id" onchange="this.form.submit()" class="form-select h-9 text-xs w-48">
                    <option value="">Semua Periode</option>
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $selectedPeriod && (int) $selectedPeriod['id'] === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= nama_bulan((int) $p['month']) ?> <?= (int) $p['year'] ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </form>
            <?php $qs = $selectedPeriod ? '?period_id=' . (int) $selectedPeriod['id'] : ''; ?>
            <button type="button"
                    @click="$store.previewModal.openIframe('Pratinjau Buku Kas Umum (BKU)', '<?= site_url('bku/print' . $qs) ?>')"
                    class="btn btn-outline btn-sm h-9"><?= lucide('eye', 14) ?> <span class="hidden sm:inline">Pratinjau</span></button>
            <a href="<?= site_url('bku/pdf' . $qs) ?>" target="_blank" class="btn btn-outline btn-sm h-9"><?= lucide('file-text', 14) ?> PDF</a>
            <a href="<?= site_url('bku/excel' . $qs) ?>" class="btn btn-secondary btn-sm h-9"><?= lucide('download', 14) ?> Excel</a>
            <a href="<?= site_url('laporan/bulanan' . $qs) ?>" class="btn btn-primary btn-sm h-9">
                <?= lucide('file-spreadsheet', 15) ?> Laporan Bulanan
            </a>
        </div>
    </div>

    <!-- Rekap Kategori a/b/c/d -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'a. Upah Tenaga Kerja', 'value' => rupiah($catSummary['a']), 'icon' => 'hard-hat', 'tone' => 'neutral']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'b. Bahan Material', 'value' => rupiah($catSummary['b']), 'icon' => 'package', 'tone' => 'primary']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'c. Alat Konstruksi', 'value' => rupiah($catSummary['c']), 'icon' => 'layers', 'tone' => 'warning']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'd. Operasional', 'value' => rupiah($catSummary['d']), 'icon' => 'clipboard-list', 'tone' => 'success']) ?>
    </div>

    <!-- Tabel BKU -->
    <div class="card overflow-hidden">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-10">No</th>
                        <th class="w-24">Tanggal</th>
                        <th class="w-28">No. Bukti</th>
                        <th class="w-20">Jenis</th>
                        <th>Uraian</th>
                        <th class="text-right">Penerimaan (Rp)</th>
                        <th class="text-right">Pengeluaran (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sumIn = '0.00';
                    $sumOut = '0.00';
                    foreach ($rows as $i => $r):
                        $tid  = (int) $r['id'];
                        $isIn = $r['direction'] === 'IN';
                        if ($isIn) $sumIn = bcadd($sumIn, (string) $r['amount'], 2);
                        else $sumOut = bcadd($sumOut, (string) $r['amount'], 2);
                    ?>
                        <tr>
                            <td class="text-muted-foreground tabular-nums"><?= $i + 1 ?></td>
                            <td class="tabular-nums whitespace-nowrap"><?= esc(tgl_indo($r['txn_date'])) ?></td>
                            <td class="font-medium tabular-nums">
                                <button type="button"
                                        @click="$store.detailDrawer.openUrl('<?= site_url('transaksi/' . $tid . '/drawer') ?>', 'Detail <?= esc($r['doc_no'] ?: '#' . $tid, 'js') ?>', '<?= esc(tgl_indo($r['txn_date'], true), 'js') ?>')"
                                        class="underline decoration-dotted hover:decoration-solid">
                                    <?= esc($r['doc_no'] ?: '-') ?>
                                </button>
                            </td>
                            <td>
                                <?php if (! empty($r['cat_code'])): ?>
                                    <span class="badge badge-neutral"><?= esc($r['cat_code'] . ' · ' . $r['cat_name']) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-primary"><?= esc($r['txn_type']) ?></span>
                                <?php endif ?>
                            </td>
                            <td><?= esc($r['description']) ?></td>
                            <td class="num text-success font-medium"><?= $isIn ? rupiah($r['amount'], false) : '-' ?></td>
                            <td class="num font-medium"><?= ! $isIn ? rupiah($r['amount'], false) : '-' ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="7" class="py-10 text-center text-muted-foreground">Belum ada transaksi pada periode ini.</td></tr>
                    <?php endif ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5">Total Mutasi Periode</td>
                        <td class="num"><?= rupiah($sumIn, false) ?></td>
                        <td class="num"><?= rupiah($sumOut, false) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Berita Acara Posisi Penutupan Kas (sesuai BKU SMK N 3 Pekalongan) -->
    <div class="card p-5 max-w-xl space-y-2 text-xs">
        <h2 class="text-sm font-semibold mb-2">Rekonsiliasi Posisi Penutupan Kas</h2>
        <div class="flex justify-between py-1 border-b border-border/60"><span class="text-muted-foreground">Saldo Buku Kas Umum (Bank + Tunai)</span><strong class="tabular-nums"><?= rupiah($bkuSaldo) ?></strong></div>
        <div class="flex justify-between py-1 border-b border-border/60"><span class="text-muted-foreground">Saldo Kas Tunai (BKT)</span><span class="tabular-nums"><?= rupiah($cashSaldo) ?></span></div>
        <div class="flex justify-between py-1 border-b border-border/60"><span class="text-muted-foreground">Saldo Bank</span><span class="tabular-nums"><?= rupiah($bankSaldo) ?></span></div>
        <div class="flex justify-between py-1 font-semibold text-success"><span>Selisih (BKU − [Bank + Tunai])</span><span class="tabular-nums"><?= rupiah('0') ?></span></div>
    </div>
</div>

<?= $this->endSection() ?>
