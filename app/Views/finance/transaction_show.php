<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl font-semibold tracking-tight tabular-nums"><?= esc($txn['doc_no'] ?: 'Transaksi #' . $txn['id']) ?></h1>
                <?= view_cell('App\Cells\BadgeCell', ['status' => $txn['status']]) ?>
            </div>
            <p class="text-xs text-muted-foreground mt-0.5"><?= esc($txn['account_name']) ?> · <?= esc(tgl_indo($txn['txn_date'], true)) ?></p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?php if ($txn['direction'] === 'OUT' && $txn['status'] === 'posted'): ?>
                <a href="<?= site_url('kuitansi/' . (int) $txn['id']) ?>" class="btn btn-secondary btn-sm"><?= lucide('receipt', 15) ?> Cetak Kuitansi</a>
            <?php endif ?>
            <?php if ($txn['status'] === 'posted' && $can('finance.reverse') && empty($txn['reversal_of_id'])): ?>
                <div x-data="modalSheet(false)">
                    <button type="button" @click="show()" class="btn btn-destructive btn-sm"><?= lucide('rotate-ccw', 15) ?> Balik Transaksi</button>
                    <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                        <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                            <h3 class="text-sm font-semibold mb-2">Buat Transaksi Pembalik (BR-08)</h3>
                            <p class="text-xs text-muted-foreground mb-3">Transaksi posted tidak pernah dihapus. Sistem akan membuat transaksi berlawanan arah pada periode terbuka.</p>
                            <form action="<?= site_url('transaksi/' . (int) $txn['id'] . '/reverse') ?>" method="post" class="space-y-3">
                                <?= csrf_field() ?>
                                <?= view_cell('App\Cells\DatePickerCell', ['name' => 'reversal_date', 'label' => 'Tanggal Pembalikan *', 'value' => $txn['txn_date'], 'required' => true]) ?>
                                <div>
                                    <label class="form-label">Alasan Pembalikan (Wajib) *</label>
                                    <textarea name="reason" required minlength="5" class="form-textarea" placeholder="Contoh: Salah input jumlah atau toko penerima..."></textarea>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                    <button type="submit" class="btn btn-destructive btn-sm">Posting Pembalikan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif ?>
            <a href="<?= site_url($txn['account_type'] === 'BANK' ? 'buku-bank' : 'bkt') ?>" class="btn btn-outline btn-sm">Kembali</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 space-y-5">
            <div class="card p-5 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div><span class="text-muted-foreground block">Arah / Jenis</span><strong><?= esc($txn['direction']) ?> · <?= esc($txn['txn_type']) ?></strong></div>
                <div><span class="text-muted-foreground block">Nilai Transaksi</span><strong class="text-base tabular-nums"><?= rupiah($txn['amount']) ?></strong></div>
                <div><span class="text-muted-foreground block">Penerima / Toko</span><strong><?= esc($txn['payee_name'] ?: '-') ?></strong></div>
                <div><span class="text-muted-foreground block">Dicatat / Disetujui</span><strong><?= esc($txn['creator_name'] ?: '-') ?></strong></div>
                <div class="col-span-2 sm:col-span-4 border-t border-border pt-3">
                    <span class="text-muted-foreground block">Uraian</span>
                    <p class="text-sm font-medium mt-0.5"><?= esc($txn['description']) ?></p>
                </div>
            </div>

            <?php if ($items !== []): ?>
                <div class="card overflow-hidden">
                    <div class="px-4 py-3 border-b border-border font-semibold text-sm">Rincian Barang (<?= count($items) ?>)</div>
                    <table class="data-table">
                        <thead>
                            <tr><th>#</th><th>Kategori</th><th>Nama Barang</th><th class="text-right">Jumlah</th><th class="text-right">Harga Satuan</th><th class="text-right">Total</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td class="tabular-nums"><?= (int) $it['line_no'] ?></td>
                                    <td><span class="badge badge-neutral"><?= esc($it['cat_code'] . ' · ' . $it['cat_name']) ?></span></td>
                                    <td><?= esc($it['item_name']) ?> <?= ! empty($it['is_asset']) ? '<span class="badge badge-primary ml-1">Aset</span>' : '' ?></td>
                                    <td class="num"><?= esc(rtrim(rtrim((string) $it['qty'], '0'), '.')) ?> <?= esc($it['unit'] ?: '') ?></td>
                                    <td class="num"><?= rupiah($it['unit_price'], false) ?></td>
                                    <td class="num font-medium"><?= rupiah($it['line_total'], false) ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>

            <!-- Pajak Transaksi -->
            <div class="card overflow-hidden">
                <div class="px-4 py-3 border-b border-border font-semibold text-sm">Rincian Pajak Tersimpan (Rule Snapshot)</div>
                <table class="data-table">
                    <thead>
                        <tr><th>Jenis Pajak</th><th class="text-right">Dasar (DPP/Bruto)</th><th class="text-right">Tarif</th><th class="text-right">Nominal Pajak</th><th>Status Setor</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($taxes as $tx): ?>
                            <tr>
                                <td class="font-medium">
                                    <?= esc($tx['tax_code']) ?> — <?= esc($tx['tax_name']) ?>
                                    <?php if (! empty($tx['is_overridden'])): ?>
                                        <span class="badge badge-warning ml-1" title="<?= esc($tx['override_reason'] ?? '') ?>">Override Manual</span>
                                    <?php endif ?>
                                </td>
                                <td class="num"><?= rupiah($tx['base_amount'], false) ?></td>
                                <td class="num"><?= esc((string) $tx['rate']) ?>%</td>
                                <td class="num font-semibold"><?= rupiah($tx['tax_amount'], false) ?></td>
                                <td class="text-xs">
                                    <?php if (! empty($tx['deposit_id'])): ?>
                                        <span class="badge badge-success">Disetor</span>
                                        <span class="text-muted-foreground ml-1 tabular-nums">NTPN: <?= esc($tx['ntpn'] ?: '-') ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Belum Disetor</span>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                        <?php if ($taxes === []): ?>
                            <tr><td colspan="5" class="py-6 text-center text-muted-foreground">Tidak ada potongan pajak pada transaksi ini.</td></tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Lampiran Bukti -->
        <div class="card p-5 space-y-4 h-fit">
            <h2 class="text-sm font-semibold">Lampiran Bukti (<?= count($attachments) ?>)</h2>
            <?php if ($can('finance.write')): ?>
                <form action="<?= site_url('transaksi/' . (int) $txn['id'] . '/lampiran') ?>" method="post" enctype="multipart/form-data" class="space-y-2">
                    <?= csrf_field() ?>
                    <input type="file" name="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-input py-1.5 text-xs">
                    <button type="submit" class="btn btn-secondary btn-sm w-full"><?= lucide('upload', 14) ?> Unggah Bukti</button>
                </form>
            <?php endif ?>
            <div class="divide-y divide-border">
                <?php foreach ($attachments as $att): ?>
                    <div class="py-2.5 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p class="font-medium truncate"><?= esc($att['original_name'] ?: basename($att['file_path'])) ?></p>
                            <p class="text-[11px] text-muted-foreground"><?= round(((int) $att['size_bytes']) / 1024, 1) ?> KB · <?= esc($att['mime']) ?></p>
                        </div>
                        <a href="<?= site_url('lampiran/' . (int) $att['id']) ?>" target="_blank" class="btn btn-outline btn-sm h-7 px-2 shrink-0">Lihat</a>
                    </div>
                <?php endforeach ?>
                <?php if ($attachments === []): ?>
                    <p class="text-xs text-muted-foreground py-3">Belum ada foto/scan nota yang diunggah.</p>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
