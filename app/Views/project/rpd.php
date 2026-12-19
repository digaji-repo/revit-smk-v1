<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Rencana Penggunaan Dana (RPD) & Realisasi</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Bandingkan rencana volume × harga satuan per item pekerjaan dengan realisasi transaksi BKT.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?php if ($rpds !== []): ?>
                <form method="get">
                    <select name="rpd_id" onchange="this.form.submit()" class="form-select h-9 text-xs w-52">
                        <?php foreach ($rpds as $r): ?>
                            <option value="<?= (int) $r['id'] ?>" <?= (int) $rpdId === (int) $r['id'] ? 'selected' : '' ?>>
                                RPD #<?= (int) $r['rpd_no'] ?> — <?= esc($r['title'] ?: 'Rencana') ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </form>
            <?php endif ?>
            <?php if ($can('rpd.write')): ?>
                <div x-data="modalSheet(false)">
                    <button type="button" @click="show()" class="btn btn-primary btn-sm h-9"><?= lucide('plus', 14) ?> Buat RPD</button>
                    <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                        <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                            <h3 class="text-sm font-semibold mb-3">Buat Dokumen RPD</h3>
                            <form action="<?= site_url('rpd/store') ?>" method="post" class="space-y-3">
                                <?= csrf_field() ?>
                                <div><label class="form-label">Nomor RPD *</label><input type="number" name="rpd_no" required min="1" value="<?= count($rpds) + 1 ?>" class="form-input"></div>
                                <div><label class="form-label">Judul RPD *</label><input type="text" name="title" required class="form-input" placeholder="RPD Tahap 1 — Pekerjaan Fisik"></div>
                                <div>
                                    <label class="form-label">Tahap Dana</label>
                                    <select name="tranche_id" class="form-select">
                                        <option value="">-- Umum --</option>
                                        <?php foreach ($tranches as $tr): ?>
                                            <option value="<?= (int) $tr['id'] ?>">Tahap <?= (int) $tr['tranche_no'] ?> (<?= esc((string) $tr['percentage']) ?>%)</option>
                                        <?php endforeach ?>
                                    </select>
                                </div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif ?>
        </div>
    </div>

    <?php if ($rpdId): ?>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Total Rencana RPD', 'value' => rupiah($totalPlan), 'icon' => 'clipboard-list', 'tone' => 'primary']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Total Realisasi Tertaut', 'value' => rupiah($totalReal), 'icon' => 'wallet', 'tone' => 'success']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Sisa Pagu RPD', 'value' => rupiah(bcsub($totalPlan, $totalReal, 2)), 'icon' => 'pie-chart']) ?>
        </div>

        <div class="card overflow-hidden">
            <div class="px-4 py-3 border-b border-border flex items-center justify-between">
                <h2 class="text-sm font-semibold">Item Pekerjaan RPD</h2>
                <?php if ($can('rpd.write')): ?>
                    <div x-data="modalSheet(false)">
                        <button type="button" @click="show()" class="btn btn-outline btn-sm h-8"><?= lucide('plus', 14) ?> Tambah Item</button>
                        <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                            <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                                <h3 class="text-sm font-semibold mb-3">Tambah Item Pekerjaan RPD</h3>
                                <form action="<?= site_url('rpd/item') ?>" method="post" class="space-y-3">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="rpd_id" value="<?= (int) $rpdId ?>">
                                    <div class="grid grid-cols-3 gap-2">
                                        <div><label class="form-label">Kode</label><input type="text" name="code" class="form-input" placeholder="I.1"></div>
                                        <div class="col-span-2"><label class="form-label">Uraian Pekerjaan *</label><input type="text" name="description" required class="form-input"></div>
                                    </div>
                                    <div class="grid grid-cols-3 gap-2">
                                        <div><label class="form-label">Volume *</label><input type="text" name="volume" value="1" required class="form-input text-right"></div>
                                        <div><label class="form-label">Satuan</label><input type="text" name="unit" placeholder="m2/ls" class="form-input"></div>
                                        <?= view_cell('App\Cells\MoneyInputCell', ['name' => 'unit_price', 'label' => 'Harga Satuan *', 'required' => true]) ?>
                                    </div>
                                    <div class="flex justify-end gap-2 pt-2">
                                        <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif ?>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr><th>Kode</th><th>Uraian Pekerjaan</th><th class="text-right">Vol</th><th class="text-right">Harga Satuan</th><th class="text-right">Rencana (Rp)</th><th class="text-right">Realisasi (Rp)</th><th class="text-right">Progres</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it):
                            $pct = bccomp((string) $it['amount'], '0', 2) > 0 ? bcdiv(bcmul((string) $it['realized_amount'], '100', 4), (string) $it['amount'], 1) : '0.0';
                        ?>
                            <tr>
                                <td class="font-mono text-xs"><?= esc($it['code'] ?: '-') ?></td>
                                <td class="font-medium"><?= esc($it['description']) ?></td>
                                <td class="num"><?= esc(rtrim(rtrim((string) $it['volume'], '0'), '.')) ?> <?= esc($it['unit'] ?: '') ?></td>
                                <td class="num"><?= rupiah($it['unit_price'], false) ?></td>
                                <td class="num font-medium"><?= rupiah($it['amount'], false) ?></td>
                                <td class="num text-primary font-medium"><?= rupiah($it['realized_amount'], false) ?></td>
                                <td class="num"><?= esc($pct) ?>%</td>
                            </tr>
                        <?php endforeach ?>
                        <?php if ($items === []): ?>
                            <tr><td colspan="7" class="py-8 text-center text-muted-foreground">Belum ada item pekerjaan di RPD ini.</td></tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <?= view_cell('App\Cells\EmptyStateCell', ['title' => 'Belum ada dokumen RPD', 'description' => 'Buat RPD Tahap 1 untuk memantau realisasi belanja terhadap rencana pekerjaan.']) ?>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
