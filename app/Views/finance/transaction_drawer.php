<div class="space-y-5 text-xs">
    <!-- Ringkasan Utama -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <?= view_cell('App\Cells\BadgeCell', ['status' => $txn['status']]) ?>
            <span class="badge badge-neutral"><?= esc($txn['account_type']) ?> · <?= esc($txn['txn_type']) ?></span>
        </div>
        <div class="flex items-center gap-1.5">
            <?php if ($txn['direction'] === 'OUT' && $txn['status'] === 'posted'): ?>
                <button type="button"
                        onclick="Alpine.store('previewModal').openIframe('Pratinjau Kuitansi <?= esc($txn['doc_no'], 'js') ?>', '<?= site_url('kuitansi/' . (int) $txn['id']) ?>')"
                        class="btn btn-secondary btn-sm h-7 text-xs">
                    <?= lucide('receipt', 13) ?> Pratinjau Kuitansi
                </button>
            <?php endif ?>
            <a href="<?= site_url('transaksi/' . (int) $txn['id']) ?>" class="btn btn-outline btn-sm h-7 text-xs">Halaman Penuh</a>
        </div>
    </div>

    <div class="rounded-lg border border-border p-4 space-y-3 bg-muted/20">
        <div class="flex items-baseline justify-between gap-3">
            <span class="text-muted-foreground">Nilai Transaksi</span>
            <span class="text-lg font-bold tabular-nums"><?= rupiah($txn['amount']) ?></span>
        </div>
        <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-border">
            <div><span class="text-muted-foreground block">Tanggal</span><strong><?= esc(tgl_indo($txn['txn_date'], true)) ?></strong></div>
            <div><span class="text-muted-foreground block">Penerima / Toko</span><strong><?= esc($txn['payee_name'] ?: '-') ?></strong></div>
            <div><span class="text-muted-foreground block">Rekening</span><strong><?= esc($txn['account_name']) ?></strong></div>
            <div><span class="text-muted-foreground block">Dicatat Oleh</span><strong><?= esc($txn['creator_name'] ?: '-') ?></strong></div>
        </div>
        <div class="pt-2 border-t border-border">
            <span class="text-muted-foreground block">Uraian</span>
            <p class="font-medium text-foreground mt-0.5 text-[13px]"><?= esc($txn['description']) ?></p>
        </div>
    </div>

    <!-- Rincian Barang -->
    <?php if ($items !== []): ?>
        <div class="space-y-2">
            <h4 class="font-semibold text-foreground">Rincian Barang (<?= count($items) ?>)</h4>
            <div class="card overflow-hidden">
                <div class="table-scroll max-h-60">
                    <table class="data-table">
                        <thead><tr><th>Barang</th><th class="text-right">Qty</th><th class="text-right">Harga</th><th class="text-right">Total</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-neutral text-[10px] py-0 mr-1"><?= esc($it['cat_code'] ?: '-') ?></span>
                                        <?= esc($it['item_name']) ?>
                                    </td>
                                    <td class="num"><?= esc(rtrim(rtrim((string) $it['qty'], '0'), '.')) ?> <?= esc($it['unit'] ?: '') ?></td>
                                    <td class="num"><?= rupiah($it['unit_price'], false) ?></td>
                                    <td class="num font-medium"><?= rupiah($it['line_total'], false) ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif ?>

    <!-- Pajak -->
    <div class="space-y-2">
        <h4 class="font-semibold text-foreground">Pajak Tersimpan (<?= count($taxes) ?>)</h4>
        <?php if ($taxes !== []): ?>
            <div class="card overflow-hidden">
                <div class="table-scroll max-h-48">
                    <table class="data-table">
                        <thead><tr><th>Jenis</th><th class="text-right">Dasar</th><th class="text-right">Tarif</th><th class="text-right">Pajak</th><th>Setor</th></tr></thead>
                        <tbody>
                            <?php foreach ($taxes as $tx): ?>
                                <tr>
                                    <td class="font-medium"><?= esc($tx['tax_code']) ?></td>
                                    <td class="num"><?= rupiah($tx['base_amount'], false) ?></td>
                                    <td class="num"><?= esc((string) $tx['rate']) ?>%</td>
                                    <td class="num font-semibold"><?= rupiah($tx['tax_amount'], false) ?></td>
                                    <td><?= ! empty($tx['deposit_id']) ? '<span class="badge badge-success">Disetor</span>' : '<span class="badge badge-warning">Belum</span>' ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <p class="text-muted-foreground rounded-md border border-dashed border-border p-3 text-center">Tidak ada potongan pajak pada transaksi ini.</p>
        <?php endif ?>
    </div>

    <!-- Lampiran Bukti dengan Preview Modal Bertingkat -->
    <div class="space-y-2">
        <h4 class="font-semibold text-foreground">Lampiran Bukti (<?= count($attachments) ?>)</h4>
        <?php if ($attachments !== []): ?>
            <div class="divide-y divide-border rounded-md border border-border">
                <?php foreach ($attachments as $att):
                    $attUrl = site_url('lampiran/' . (int) $att['id']);
                    $isImg  = str_starts_with((string) $att['mime'], 'image/');
                ?>
                    <div class="p-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-medium truncate"><?= esc($att['original_name'] ?: basename($att['file_path'])) ?></p>
                            <p class="text-[11px] text-muted-foreground"><?= round(((int) $att['size_bytes']) / 1024, 1) ?> KB</p>
                        </div>
                        <button type="button"
                                onclick="Alpine.store('previewModal').<?= $isImg ? 'openImage' : 'openIframe' ?>('Lampiran: <?= esc($att['original_name'] ?: 'Bukti', 'js') ?>', '<?= $attUrl ?>')"
                                class="btn btn-outline btn-sm h-7 text-xs shrink-0">Pratinjau</button>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <?php if ($can('finance.write')): ?>
            <form action="<?= site_url('transaksi/' . (int) $txn['id'] . '/lampiran') ?>" method="post" enctype="multipart/form-data" class="flex items-center gap-2 pt-1">
                <?= csrf_field() ?>
                <input type="file" name="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-input h-8 py-1 text-xs flex-1">
                <button type="submit" class="btn btn-secondary btn-sm h-8 shrink-0">Unggah</button>
            </form>
        <?php endif ?>
    </div>

    <!-- Aksi Pembalikan (BR-08) -->
    <?php if ($txn['status'] === 'posted' && $can('finance.reverse') && empty($txn['reversal_of_id'])): ?>
        <details class="rounded-md border border-destructive/30 p-3">
            <summary class="cursor-pointer font-semibold text-destructive">Buat Transaksi Pembalik (BR-08)</summary>
            <form action="<?= site_url('transaksi/' . (int) $txn['id'] . '/reverse') ?>" method="post" class="mt-3 space-y-2.5">
                <?= csrf_field() ?>
                <div><label class="form-label">Tanggal Pembalikan *</label><input type="date" name="reversal_date" value="<?= esc($txn['txn_date']) ?>" required class="form-input h-8 text-xs"></div>
                <div><label class="form-label">Alasan Pembalikan (Wajib) *</label><textarea name="reason" required minlength="5" class="form-textarea text-xs" placeholder="Jelaskan alasan pembalikan..."></textarea></div>
                <button type="submit" class="btn btn-destructive btn-sm w-full">Posting Pembalikan</button>
            </form>
        </details>
    <?php endif ?>
</div>
