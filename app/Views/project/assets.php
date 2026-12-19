<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Buku Inventaris Hasil Pengadaan</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Barang bertanda aset dari BKT otomatis masuk ke sini (BR-12). Total nilai perolehan: <strong class="text-foreground tabular-nums"><?= rupiah($totalValue) ?></strong></p>
        </div>
        <?php if ($pendingSync > 0 && $can('project.write')): ?>
            <form action="<?= site_url('inventaris/sync') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary btn-sm">Sinkronkan <?= $pendingSync ?> Item Aset dari BKT</button>
            </form>
        <?php endif ?>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tgl Perolehan</th>
                        <th>No. Bukti</th>
                        <th>No. BAST</th>
                        <th>Nama Barang</th>
                        <th>Merek / Spesifikasi</th>
                        <th class="text-right">Jumlah</th>
                        <th class="text-right">Harga Satuan</th>
                        <th class="text-right">Nilai Perolehan</th>
                        <th>Kondisi</th>
                        <?php if ($can('project.write')): ?><th class="w-20">Aksi</th><?php endif ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assets as $a): ?>
                        <tr>
                            <td class="tabular-nums whitespace-nowrap"><?= esc(tgl_indo($a['acquired_date'])) ?></td>
                            <td class="tabular-nums text-xs"><?= esc($a['doc_no'] ?: '-') ?></td>
                            <td class="font-mono text-xs"><?= esc($a['bast_no'] ?: '-') ?></td>
                            <td class="font-medium"><?= esc($a['name']) ?></td>
                            <td class="text-xs text-muted-foreground"><?= esc(trim(($a['brand'] ?: '') . ' ' . ($a['spec'] ?: '')) ?: '-') ?></td>
                            <td class="num"><?= esc(rtrim(rtrim((string) $a['qty'], '0'), '.')) ?> <?= esc($a['unit'] ?: '') ?></td>
                            <td class="num"><?= rupiah($a['unit_price'], false) ?></td>
                            <td class="num font-semibold"><?= rupiah($a['acquisition_value'], false) ?></td>
                            <td><span class="badge <?= $a['condition'] === 'Baik' ? 'badge-success' : 'badge-warning' ?>"><?= esc($a['condition']) ?></span></td>
                            <?php if ($can('project.write')): ?>
                                <td>
                                    <div x-data="modalSheet(false)">
                                        <button type="button" @click="show()" class="btn btn-ghost btn-sm h-7 px-2"><?= lucide('pencil', 14) ?></button>
                                        <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                                            <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                                                <h3 class="text-sm font-semibold mb-3">Lengkapi BAST & Kondisi: <?= esc($a['name']) ?></h3>
                                                <form action="<?= site_url('inventaris/' . (int) $a['id']) ?>" method="post" class="space-y-3">
                                                    <?= csrf_field() ?>
                                                    <div><label class="form-label">Nomor BAST</label><input type="text" name="bast_no" value="<?= esc($a['bast_no'] ?? '') ?>" class="form-input"></div>
                                                    <div><label class="form-label">Merek / Tipe</label><input type="text" name="brand" value="<?= esc($a['brand'] ?? '') ?>" class="form-input"></div>
                                                    <div><label class="form-label">Spesifikasi</label><textarea name="spec" class="form-textarea"><?= esc($a['spec'] ?? '') ?></textarea></div>
                                                    <div>
                                                        <label class="form-label">Kondisi</label>
                                                        <select name="condition" class="form-select">
                                                            <?php foreach (['Baik', 'Rusak Ringan', 'Rusak Berat'] as $cond): ?>
                                                                <option value="<?= $cond ?>" <?= $a['condition'] === $cond ? 'selected' : '' ?>><?= $cond ?></option>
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
                                </td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($assets === []): ?>
                        <tr><td colspan="10" class="py-10 text-center text-muted-foreground">Belum ada barang di Buku Inventaris. Centang "Aset" pada rincian belanja BKT atau klik tombol Sinkronkan.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
