<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Laporan Keuangan Bulanan</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Matriks pengeluaran Upah / Bahan / Alat / Operasional, sisa kas & bank, cover, dan tanda tangan pejabat.</p>
        </div>
        <?php if ($report): ?>
            <?php $pId = (int) $report['period']['id']; ?>
            <div class="flex flex-wrap items-center gap-2">
                <?= view('partials/info_guide', ['guideKey' => 'bulanan']) ?>
                <form method="get">
                    <select name="period_id" onchange="this.form.submit()" class="form-select h-9 text-xs w-48">
                        <?php foreach ($periods as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) $p['id'] === $pId ? 'selected' : '' ?>>
                                <?= nama_bulan((int) $p['month']) ?> <?= (int) $p['year'] ?> (<?= $p['status'] === 'closed' ? 'Terkunci' : 'Terbuka' ?>)
                            </option>
                        <?php endforeach ?>
                    </select>
                </form>
                <button type="button"
                        @click="$store.previewModal.openIframe('Pratinjau Laporan Keuangan Bulanan', '<?= site_url('laporan/bulanan/print?period_id=' . $pId) ?>')"
                        class="btn btn-outline btn-sm h-9"><?= lucide('eye', 15) ?> Pratinjau</button>
                <a href="<?= site_url('laporan/bulanan/pdf?period_id=' . $pId) ?>" target="_blank" class="btn btn-secondary btn-sm h-9"><?= lucide('file-text', 15) ?> PDF</a>
                <a href="<?= site_url('laporan/bulanan/excel?period_id=' . $pId) ?>" class="btn btn-primary btn-sm h-9"><?= lucide('download', 15) ?> Excel (.xlsx)</a>
            </div>
        <?php endif ?>
    </div>

    <?php if (! $report): ?>
        <?= view_cell('App\Cells\EmptyStateCell', ['title' => 'Belum ada periode', 'description' => 'Buka minimal satu periode bulan terlebih dahulu.']) ?>
    <?php else: ?>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Upah (a)', 'value' => rupiah($report['catTotals']['a']), 'icon' => 'hard-hat']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Bahan (b)', 'value' => rupiah($report['catTotals']['b']), 'icon' => 'package', 'tone' => 'primary']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Alat (c)', 'value' => rupiah($report['catTotals']['c']), 'icon' => 'layers', 'tone' => 'warning']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Operasional (d)', 'value' => rupiah($report['catTotals']['d']), 'icon' => 'clipboard-list']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Total Belanja Bulan Ini', 'value' => rupiah($report['totalExpense']), 'sub' => 'Sisa Tunai: ' . rupiah($report['cashClosing']), 'icon' => 'wallet', 'tone' => 'success']) ?>
        </div>

        <div class="card overflow-hidden">
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="w-10">No</th>
                            <th class="w-24">Tanggal</th>
                            <th>Uraian / Rincian</th>
                            <th class="w-24">No. Bukti</th>
                            <th class="text-right">Penerimaan</th>
                            <th class="text-right">Upah (a)</th>
                            <th class="text-right">Bahan (b)</th>
                            <th class="text-right">Alat (c)</th>
                            <th class="text-right">Operasional (d)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['txns'] as $idx => $t):
                            $items = $report['itemsByTxn'][(int) $t['id']] ?? [];
                            $isIn  = $t['direction'] === 'IN';
                        ?>
                            <tr class="bg-muted/20">
                                <td class="tabular-nums text-muted-foreground"><?= $idx + 1 ?></td>
                                <td class="tabular-nums whitespace-nowrap"><?= esc(tgl_indo($t['txn_date'])) ?></td>
                                <td class="font-medium"><?= esc($t['description']) ?></td>
                                <td class="tabular-nums whitespace-nowrap"><?= esc($t['doc_no'] ?: '-') ?></td>
                                <td class="num text-success font-medium"><?= $isIn ? rupiah($t['amount'], false) : '' ?></td>
                                <td colspan="4"></td>
                            </tr>
                            <?php foreach ($items as $it):
                                $c = $it['cat_code'] ?? '';
                            ?>
                                <tr>
                                    <td></td>
                                    <td></td>
                                    <td class="pl-6 text-xs text-muted-foreground">
                                        <?= esc(rtrim(rtrim((string) $it['qty'], '0'), '.')) ?> <?= esc($it['unit'] ?: '') ?> <?= esc($it['item_name']) ?>
                                    </td>
                                    <td></td>
                                    <td></td>
                                    <td class="num text-xs"><?= $c === 'a' ? rupiah($it['line_total'], false) : '' ?></td>
                                    <td class="num text-xs"><?= $c === 'b' ? rupiah($it['line_total'], false) : '' ?></td>
                                    <td class="num text-xs"><?= $c === 'c' ? rupiah($it['line_total'], false) : '' ?></td>
                                    <td class="num text-xs"><?= $c === 'd' ? rupiah($it['line_total'], false) : '' ?></td>
                                </tr>
                            <?php endforeach ?>
                        <?php endforeach ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5">JUMLAH PENGELUARAN BULAN <?= strtoupper(nama_bulan((int) $report['period']['month'])) ?> <?= (int) $report['period']['year'] ?></td>
                            <td class="num"><?= rupiah($report['catTotals']['a'], false) ?></td>
                            <td class="num"><?= rupiah($report['catTotals']['b'], false) ?></td>
                            <td class="num"><?= rupiah($report['catTotals']['c'], false) ?></td>
                            <td class="num"><?= rupiah($report['catTotals']['d'], false) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="card p-5 space-y-2 text-xs">
                <h2 class="text-sm font-semibold mb-2">Posisi Saldo Akhir <?= nama_bulan((int) $report['period']['month']) ?> <?= (int) $report['period']['year'] ?></h2>
                <div class="flex justify-between py-1 border-b border-border/60"><span>Saldo Bank Awal Bulan</span><span class="tabular-nums"><?= rupiah($report['bankOpening']) ?></span></div>
                <div class="flex justify-between py-1 border-b border-border/60"><span>Saldo Bank Akhir Bulan</span><strong class="tabular-nums"><?= rupiah($report['bankClosing']) ?></strong></div>
                <div class="flex justify-between py-1 border-b border-border/60"><span>Saldo Kas Tunai Awal Bulan</span><span class="tabular-nums"><?= rupiah($report['cashOpening']) ?></span></div>
                <div class="flex justify-between py-1 border-b border-border/60"><span>Saldo Kas Tunai Akhir Bulan</span><strong class="tabular-nums"><?= rupiah($report['cashClosing']) ?></strong></div>
                <div class="flex justify-between py-1 font-semibold"><span>Total Saldo BKU (Bank + Tunai)</span><span class="tabular-nums text-primary"><?= rupiah($report['bkuClosing']) ?></span></div>
            </div>
            <div class="card p-5 text-xs space-y-2">
                <h2 class="text-sm font-semibold mb-2">Pejabat Penandatangan Laporan</h2>
                <div class="flex justify-between py-1 border-b border-border/60"><span>Kepala Sekolah</span><strong><?= esc($report['officials']['kepala_sekolah']['name'] ?? '-') ?></strong></div>
                <div class="flex justify-between py-1 border-b border-border/60"><span>Ketua P2SP</span><strong><?= esc($report['officials']['ketua_p2sp']['name'] ?? '-') ?></strong></div>
                <div class="flex justify-between py-1"><span>Bendahara P2SP</span><strong><?= esc($report['officials']['bendahara']['name'] ?? '-') ?></strong></div>
            </div>
        </div>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
