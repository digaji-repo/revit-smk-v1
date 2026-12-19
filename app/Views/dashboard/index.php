<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php if (! empty($noProgram)): ?>
    <?= view_cell('App\Cells\EmptyStateCell', [
        'title'       => 'Belum ada program aktif',
        'description' => 'Buat program revitalisasi pada sekolah aktif untuk mulai mengelola keuangan.',
        'actionLabel' => 'Buka Sekolah & Program',
        'actionUrl'   => site_url('master/sekolah'),
    ]) ?>
<?php else: ?>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight"><?= esc($activeSchool['name']) ?></h1>
                <p class="text-xs text-muted-foreground mt-0.5"><?= esc($activeProgram['name']) ?> · Tahun <?= esc((string) $activeProgram['fiscal_year']) ?> · NPSN <?= esc($activeSchool['npsn']) ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?php if ($can('finance.write')): ?>
                    <a href="<?= site_url('bkt/tambah') ?>" class="btn btn-primary btn-sm"><?= lucide('plus', 15) ?> Catat Belanja</a>
                <?php endif ?>
                <a href="<?= site_url('laporan/bulanan') ?>" class="btn btn-secondary btn-sm"><?= lucide('file-spreadsheet', 15) ?> Laporan Bulanan</a>
            </div>
        </div>

        <?php if ($unconfirmedRules > 0): ?>
            <?= view_cell('App\Cells\AlertCell', [
                'type'    => 'warning',
                'title'   => "{$unconfirmedRules} aturan pajak aktif bertanda Perlu Konfirmasi",
                'message' => 'Pastikan tarif PPN dan PPh di menu Pengaturan → Aturan Pajak sudah sesuai dengan juknis/konsultan pajak.',
            ]) ?>
        <?php endif ?>

        <!-- KPI Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Saldo Bank', 'value' => rupiah($bankBalance), 'sub' => 'Dana cair: ' . rupiah($received), 'icon' => 'landmark', 'tone' => 'primary']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Saldo Kas Tunai', 'value' => rupiah($cashBalance), 'sub' => 'Siap dibelanjakan di BKT', 'icon' => 'wallet', 'tone' => 'success']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Realisasi Belanja', 'value' => rupiah($spent), 'sub' => $progress . '% dari pagu ' . rupiah($budget), 'icon' => 'pie-chart', 'tone' => 'neutral']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Pajak Belum Disetor', 'value' => rupiah($taxUnpaid), 'sub' => 'Catat NTPN di Bukti Setor', 'icon' => 'percent', 'tone' => bccomp($taxUnpaid, '0', 2) > 0 ? 'warning' : 'success']) ?>
        </div>

        <!-- Progress Anggaran -->
        <div class="card p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-semibold text-sm">Progres Penyerapan Anggaran</span>
                <span class="tabular-nums text-muted-foreground">Realisasi <strong class="text-foreground"><?= rupiah($spent) ?></strong> dari Pagu <strong class="text-foreground"><?= rupiah($budget) ?></strong> (<?= esc($progress) ?>%)</span>
            </div>
            <div class="h-3 w-full rounded-full bg-secondary overflow-hidden">
                <div class="h-full bg-primary rounded-full transition-all" style="width: <?= min(100, max(0, (float) $progress)) ?>%"></div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Breakdown Kategori -->
            <div class="card p-5 space-y-3">
                <h2 class="text-sm font-semibold">Realisasi per Jenis Biaya (a/b/c/d)</h2>
                <div class="space-y-3">
                    <?php foreach ($cats as $c):
                        $pct = bccomp($spent, '0', 2) > 0 ? (float) bcdiv(bcmul((string) $c['total'], '100', 4), $spent, 2) : 0;
                    ?>
                        <div class="space-y-1 text-xs">
                            <div class="flex justify-between">
                                <span class="font-medium"><?= esc($c['category_code']) ?>. <?= esc($c['category_name']) ?></span>
                                <span class="tabular-nums font-semibold"><?= rupiah($c['total']) ?> <span class="text-muted-foreground font-normal">(<?= number_format($pct, 1) ?>%)</span></span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-secondary overflow-hidden">
                                <div class="h-full bg-primary/80 rounded-full" style="width: <?= min(100, $pct) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach ?>
                    <?php if ($cats === []): ?>
                        <p class="text-xs text-muted-foreground">Belum ada realisasi belanja.</p>
                    <?php endif ?>
                </div>
            </div>

            <!-- Realisasi Bulanan -->
            <div class="card p-5 space-y-3">
                <h2 class="text-sm font-semibold">Realisasi per Bulan</h2>
                <div class="space-y-2.5 text-xs">
                    <?php
                    $maxM = '1.00';
                    foreach ($monthly as $m) {
                        if (bccomp((string) $m['total'], $maxM, 2) > 0) $maxM = (string) $m['total'];
                    }
                    foreach ($monthly as $m):
                        $w = (float) bcdiv(bcmul((string) $m['total'], '100', 4), $maxM, 2);
                    ?>
                        <div class="space-y-1">
                            <div class="flex justify-between">
                                <span class="font-medium"><?= nama_bulan((int) $m['month']) ?> <?= (int) $m['year'] ?></span>
                                <span class="tabular-nums font-semibold"><?= rupiah($m['total']) ?></span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-secondary overflow-hidden">
                                <div class="h-full bg-success rounded-full" style="width: <?= min(100, $w) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach ?>
                    <?php if ($monthly === []): ?>
                        <p class="text-xs text-muted-foreground">Belum ada realisasi bulanan.</p>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <!-- Transaksi Terakhir -->
        <div class="card overflow-hidden">
            <div class="px-4 py-3 border-b border-border flex items-center justify-between">
                <h2 class="text-sm font-semibold">Transaksi Terakhir</h2>
                <a href="<?= site_url('bkt') ?>" class="text-xs text-primary hover:underline">Lihat semua di BKT →</a>
            </div>
            <div class="table-scroll max-h-96">
                <table class="data-table">
                    <thead>
                        <tr><th>Tanggal</th><th>Rekening</th><th>No. Bukti</th><th>Uraian</th><th class="text-right">Jumlah</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTxns as $t): $tid = (int) $t['id']; ?>
                            <tr>
                                <td class="tabular-nums whitespace-nowrap"><?= esc(tgl_indo($t['txn_date'])) ?></td>
                                <td><span class="badge badge-neutral"><?= esc($t['account_type']) ?></span></td>
                                <td class="font-medium tabular-nums">
                                    <button type="button"
                                            @click="$store.detailDrawer.openUrl('<?= site_url('transaksi/' . $tid . '/drawer') ?>', 'Detail <?= esc($t['doc_no'] ?: '#' . $tid, 'js') ?>', '<?= esc(tgl_indo($t['txn_date'], true), 'js') ?>')"
                                            class="underline decoration-dotted hover:decoration-solid">
                                        <?= esc($t['doc_no'] ?: '-') ?>
                                    </button>
                                </td>
                                <td class="max-w-md truncate"><?= esc($t['description']) ?></td>
                                <td class="num font-medium <?= $t['direction'] === 'IN' ? 'text-success' : '' ?>"><?= ($t['direction'] === 'IN' ? '+ ' : '- ') . rupiah($t['amount'], false) ?></td>
                                <td><?= view_cell('App\Cells\BadgeCell', ['status' => $t['status']]) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif ?>

<?= $this->endSection() ?>
