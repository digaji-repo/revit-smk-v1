<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Buku Bank</h1>
            <p class="text-xs text-muted-foreground mt-0.5"><?= esc($bank['name'] ?? 'Rekening Bank') ?> · Saldo berjalan otomatis dari transaksi posted.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?= view('partials/info_guide', ['guideKey' => 'bank']) ?>
            <form method="get" class="flex items-center gap-2">
                <select name="period_id" onchange="this.form.submit()" class="form-select h-9 text-xs w-44">
                    <option value="">Semua Periode</option>
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (int) $periodId === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= nama_bulan((int) $p['month']) ?> <?= (int) $p['year'] ?> (<?= $p['status'] === 'closed' ? 'Terkunci' : 'Terbuka' ?>)
                        </option>
                    <?php endforeach ?>
                </select>
            </form>

            <?php $qs = $periodId ? '?period_id=' . (int) $periodId : ''; ?>
            <button type="button"
                    @click="$store.previewModal.openIframe('Pratinjau Buku Bank', '<?= site_url('buku-bank/print' . $qs) ?>')"
                    class="btn btn-outline btn-sm h-9" title="Pratinjau Cetak"><?= lucide('eye', 14) ?> <span class="hidden sm:inline">Pratinjau</span></button>
            <a href="<?= site_url('buku-bank/pdf' . $qs) ?>" target="_blank" class="btn btn-outline btn-sm h-9"><?= lucide('file-text', 14) ?> PDF</a>
            <a href="<?= site_url('buku-bank/excel' . $qs) ?>" class="btn btn-outline btn-sm h-9"><?= lucide('download', 14) ?> Excel</a>

            <?php if ($can('finance.write')): ?>
                <!-- Modal Catat Dana Masuk Tahap -->
                <div x-data="modalSheet(false)">
                    <button type="button" @click="show()" class="btn btn-secondary btn-sm h-9">
                        <?= lucide('plus', 15) ?> <span>Catat Dana Masuk</span>
                    </button>
                    <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                        <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-sm font-semibold">Catat Penerimaan Dana Tahap</h3>
                                <button type="button" @click="close()" class="btn btn-ghost btn-icon h-7 w-7"><?= lucide('x', 15) ?></button>
                            </div>
                            <form action="<?= site_url('buku-bank/tranche') ?>" method="post" class="space-y-3">
                                <?= csrf_field() ?>
                                <div>
                                    <label class="form-label">Pilih Tahap Pencairan *</label>
                                    <select name="tranche_no" class="form-select" required>
                                        <?php foreach ($tranches as $tr): ?>
                                            <option value="<?= (int) $tr['tranche_no'] ?>" <?= $tr['status'] === 'received' ? 'disabled' : '' ?>>
                                                Tahap <?= (int) $tr['tranche_no'] ?> (<?= esc((string) $tr['percentage']) ?>% — <?= rupiah($tr['planned_amount']) ?>) <?= $tr['status'] === 'received' ? '[Sudah Cair]' : '' ?>
                                            </option>
                                        <?php endforeach ?>
                                    </select>
                                </div>
                                <?= view_cell('App\Cells\DatePickerCell', ['name' => 'txn_date', 'label' => 'Tanggal Dana Masuk *', 'value' => date('Y-m-d'), 'required' => true]) ?>
                                <?= view_cell('App\Cells\MoneyInputCell', ['name' => 'amount', 'label' => 'Nominal Diterima *', 'required' => true]) ?>
                                <div>
                                    <label class="form-label">Uraian</label>
                                    <input type="text" name="description" class="form-input" placeholder="Terima dari Direktorat PSMP Jakarta (Tahap 2)">
                                </div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Posting Dana Masuk</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Modal Tarik Tunai (CA.n) -->
                <div x-data="modalSheet(false)">
                    <button type="button" @click="show()" class="btn btn-primary btn-sm h-9">
                        <?= lucide('arrow-right-left', 15) ?> <span>Tarik Tunai (CA)</span>
                    </button>
                    <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                        <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-sm font-semibold">Penarikan Tunai dari Bank ke Kas</h3>
                                <button type="button" @click="close()" class="btn btn-ghost btn-icon h-7 w-7"><?= lucide('x', 15) ?></button>
                            </div>
                            <p class="text-xs text-muted-foreground mb-3">Otomatis mencatat 2 baris berpasangan: <strong>Keluar di Buku Bank</strong> dan <strong>Masuk di Kas Tunai (BKT)</strong> dengan kode <code>CA.n</code> yang sama.</p>
                            <form action="<?= site_url('buku-bank/withdraw') ?>" method="post" class="space-y-3">
                                <?= csrf_field() ?>
                                <?= view_cell('App\Cells\DatePickerCell', ['name' => 'txn_date', 'label' => 'Tanggal Penarikan *', 'value' => date('Y-m-d'), 'required' => true]) ?>
                                <?= view_cell('App\Cells\MoneyInputCell', ['name' => 'amount', 'label' => 'Jumlah Penarikan *', 'required' => true]) ?>
                                <div>
                                    <label class="form-label">Uraian</label>
                                    <input type="text" name="description" class="form-input" placeholder="Pengambilan tunai dari bank">
                                </div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Posting Penarikan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif ?>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Total Masuk Bank', 'value' => rupiah($totalIn), 'sub' => 'Dana cair Direktorat PSMP', 'icon' => 'landmark', 'tone' => 'primary']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Total Penarikan Tunai', 'value' => rupiah($totalOut), 'sub' => 'Masuk ke Kas Tunai (CA)', 'icon' => 'arrow-right-left', 'tone' => 'warning']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Saldo Bank Saat Ini', 'value' => rupiah($lastBalance), 'sub' => 'Tidak boleh negatif', 'icon' => 'wallet', 'tone' => 'success']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Progres Belanja', 'value' => $progress . '%', 'sub' => rupiah($totalSpent) . ' / ' . rupiah($activeProgram['total_budget'] ?? '0'), 'icon' => 'pie-chart', 'tone' => 'neutral']) ?>
    </div>

    <!-- Tabel Buku Bank -->
    <div class="card overflow-hidden">
        <div class="hidden md:block table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-12">No</th>
                        <th class="w-28">Tanggal</th>
                        <th class="w-28">No. Bukti</th>
                        <th>Uraian</th>
                        <th class="text-right">Penerimaan (Rp)</th>
                        <th class="text-right">Pengeluaran (Rp)</th>
                        <th class="text-right">Saldo Bank (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): $tid = (int) $r['id']; ?>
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
                            <td><?= esc($r['description']) ?></td>
                            <td class="num text-success font-medium"><?= $r['masuk'] !== null ? rupiah($r['masuk'], false) : '-' ?></td>
                            <td class="num text-destructive font-medium"><?= $r['keluar'] !== null ? rupiah($r['keluar'], false) : '-' ?></td>
                            <td class="num font-semibold"><?= rupiah($r['saldo'], false) ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="7" class="py-10 text-center text-muted-foreground">Belum ada transaksi di Buku Bank pada periode ini.</td></tr>
                    <?php endif ?>
                </tbody>
                <?php if ($rows !== []): ?>
                    <tfoot>
                        <tr>
                            <td colspan="4">Jumlah / Saldo Akhir</td>
                            <td class="num"><?= rupiah($totalIn, false) ?></td>
                            <td class="num"><?= rupiah($totalOut, false) ?></td>
                            <td class="num"><?= rupiah($lastBalance, false) ?></td>
                        </tr>
                    </tfoot>
                <?php endif ?>
            </table>
        </div>

        <!-- Mobile Card List -->
        <div class="md:hidden divide-y divide-border">
            <?php foreach ($rows as $r): $tid = (int) $r['id']; ?>
                <button type="button"
                        @click="$store.detailDrawer.openUrl('<?= site_url('transaksi/' . $tid . '/drawer') ?>', 'Detail <?= esc($r['doc_no'] ?: '#' . $tid, 'js') ?>', '<?= esc(tgl_indo($r['txn_date'], true), 'js') ?>')"
                        class="w-full text-left block p-3.5 hover:bg-muted/30">
                    <div class="flex items-center justify-between text-xs text-muted-foreground">
                        <span class="font-semibold text-foreground tabular-nums"><?= esc($r['doc_no'] ?: '-') ?></span>
                        <span class="tabular-nums"><?= esc(tgl_indo($r['txn_date'])) ?></span>
                    </div>
                    <p class="text-xs mt-1"><?= esc($r['description']) ?></p>
                    <div class="flex items-center justify-between mt-2 text-xs tabular-nums">
                        <span class="<?= $r['masuk'] !== null ? 'text-success' : 'text-destructive' ?> font-semibold">
                            <?= $r['masuk'] !== null ? '+ ' . rupiah($r['masuk']) : '- ' . rupiah($r['keluar']) ?>
                        </span>
                        <span class="text-muted-foreground">Saldo: <strong class="text-foreground"><?= rupiah($r['saldo']) ?></strong></span>
                    </div>
                </button>
            <?php endforeach ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
