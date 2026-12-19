<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Buku Kas Tunai (BKT)</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Pencatatan belanja tunai dengan rincian barang, pajak otomatis, dan saldo berjalan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="get" class="flex flex-wrap items-center gap-2">
                <select name="period_id" onchange="this.form.submit()" class="form-select h-9 text-xs w-44">
                    <option value="">Semua Periode</option>
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (int) $periodId === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= nama_bulan((int) $p['month']) ?> <?= (int) $p['year'] ?>
                        </option>
                    <?php endforeach ?>
                </select>
                <input type="text" name="q" value="<?= esc($search) ?>" placeholder="Cari bukti / uraian / toko..." class="form-input h-9 text-xs w-48">
                <button type="submit" class="btn btn-secondary btn-sm h-9">Filter</button>
            </form>
            <?php if ($can('finance.write')): ?>
                <a href="<?= site_url('bkt/tambah') ?>" class="btn btn-primary btn-sm h-9">
                    <?= lucide('plus', 15) ?> <span>Catat Belanja Tunai</span>
                </a>
            <?php endif ?>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Penerimaan Tunai (CA)', 'value' => rupiah($totalIn), 'icon' => 'arrow-right-left', 'tone' => 'primary']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Total Belanja Tunai', 'value' => rupiah($totalOut), 'icon' => 'wallet', 'tone' => 'warning']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Saldo Kas Tunai', 'value' => rupiah($lastBalance), 'sub' => 'Tidak boleh negatif (BR-03)', 'icon' => 'shield-check', 'tone' => 'success']) ?>
    </div>

    <!-- Draft Menunggu Persetujuan -->
    <?php if ($drafts !== []): ?>
        <div class="card border-warning/40 overflow-hidden">
            <div class="px-4 py-2.5 bg-warning/10 border-b border-warning/30 flex items-center justify-between">
                <span class="text-xs font-semibold text-warning">Transaksi Draft / Menunggu Persetujuan (<?= count($drafts) ?>)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr><th>Tanggal</th><th>No. Bukti</th><th>Uraian</th><th>Pembuat</th><th class="text-right">Jumlah</th><th class="w-32">Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($drafts as $d): ?>
                            <tr>
                                <td class="tabular-nums"><?= esc(tgl_indo($d['txn_date'])) ?></td>
                                <td class="font-medium"><?= esc($d['doc_no']) ?></td>
                                <td><a href="<?= site_url('transaksi/' . (int) $d['id']) ?>" class="text-primary hover:underline"><?= esc($d['description']) ?></a></td>
                                <td class="text-xs"><?= esc($d['creator_name'] ?: '-') ?></td>
                                <td class="num font-medium"><?= rupiah($d['amount']) ?></td>
                                <td>
                                    <?php if ($can('finance.approve')): ?>
                                        <form action="<?= site_url('transaksi/' . (int) $d['id'] . '/approve') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-primary btn-sm h-7 text-xs">Setujui & Posting</button>
                                        </form>
                                    <?php else: ?>
                                        <?= view_cell('App\Cells\BadgeCell', ['status' => 'draft']) ?>
                                    <?php endif ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif ?>

    <!-- Tabel BKT Desktop -->
    <div class="card overflow-hidden">
        <div class="hidden md:block overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-10">No</th>
                        <th class="w-24">Tanggal</th>
                        <th class="w-28">No. Bukti</th>
                        <th>Uraian & Rincian Barang</th>
                        <th class="text-right">Masuk (Rp)</th>
                        <th class="text-right">Keluar (Rp)</th>
                        <th class="text-right">Saldo (Rp)</th>
                        <th class="w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $idx => $r):
                        $tid   = (int) $r['id'];
                        $items = $itemsByTxn[$tid] ?? [];
                        $taxes = $taxesByTxn[$tid] ?? [];
                        $attN  = $attachCount[$tid] ?? 0;
                    ?>
                        <tr x-data="{ open: false }">
                            <td class="text-muted-foreground tabular-nums"><?= $idx + 1 ?></td>
                            <td class="tabular-nums whitespace-nowrap"><?= esc(tgl_indo($r['txn_date'])) ?></td>
                            <td class="font-medium tabular-nums whitespace-nowrap">
                                <a href="<?= site_url('transaksi/' . $tid) ?>" class="text-primary hover:underline"><?= esc($r['doc_no'] ?: '-') ?></a>
                            </td>
                            <td>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="font-medium"><?= esc($r['description']) ?></span>
                                        <?php if (! empty($r['payee_name'])): ?>
                                            <span class="text-xs text-muted-foreground"> · <?= esc($r['payee_name']) ?></span>
                                        <?php endif ?>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <?php foreach ($taxes as $tx): ?>
                                            <span class="badge badge-neutral text-[10px] py-0"><?= esc($tx['tax_code']) ?></span>
                                        <?php endforeach ?>
                                        <?php if ($attN > 0): ?>
                                            <span class="badge badge-primary text-[10px] py-0" title="<?= $attN ?> lampiran"><?= lucide('paperclip', 11) ?> <?= $attN ?></span>
                                        <?php endif ?>
                                    </div>
                                </div>
                                <?php if ($items !== []): ?>
                                    <button type="button" @click="open = !open" class="text-[11px] text-primary hover:underline mt-1 inline-flex items-center gap-1">
                                        <span x-text="open ? 'Sembunyikan rincian (<?= count($items) ?>)' : 'Lihat rincian barang (<?= count($items) ?>)'"></span>
                                    </button>
                                    <div x-show="open" x-cloak class="mt-2 rounded border border-border bg-muted/30 p-2 text-xs space-y-1">
                                        <?php foreach ($items as $it): ?>
                                            <div class="flex items-center justify-between gap-2">
                                                <span>
                                                    <span class="badge badge-neutral text-[10px] py-0 mr-1"><?= esc($it['cat_code'] ?: '-') ?></span>
                                                    <?= esc(rtrim(rtrim((string) $it['qty'], '0'), '.')) ?> <?= esc($it['unit'] ?: '') ?> <?= esc($it['item_name']) ?>
                                                    <span class="text-muted-foreground">@ <?= rupiah($it['unit_price'], false) ?></span>
                                                </span>
                                                <span class="tabular-nums font-medium"><?= rupiah($it['line_total'], false) ?></span>
                                            </div>
                                        <?php endforeach ?>
                                    </div>
                                <?php endif ?>
                            </td>
                            <td class="num text-success font-medium"><?= $r['masuk'] !== null ? rupiah($r['masuk'], false) : '-' ?></td>
                            <td class="num font-medium"><?= $r['keluar'] !== null ? rupiah($r['keluar'], false) : '-' ?></td>
                            <td class="num font-semibold"><?= rupiah($r['saldo'], false) ?></td>
                            <td class="whitespace-nowrap">
                                <a href="<?= site_url('transaksi/' . $tid) ?>" class="btn btn-ghost btn-sm h-7 px-2" title="Detail"><?= lucide('eye', 14) ?></a>
                                <?php if ($r['direction'] === 'OUT'): ?>
                                    <a href="<?= site_url('kuitansi/' . $tid) ?>" class="btn btn-ghost btn-sm h-7 px-2" title="Kuitansi"><?= lucide('receipt', 14) ?></a>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="8" class="py-10 text-center text-muted-foreground">Belum ada transaksi kas tunai.</td></tr>
                    <?php endif ?>
                </tbody>
                <?php if ($rows !== []): ?>
                    <tfoot>
                        <tr>
                            <td colspan="4">Jumlah / Saldo Akhir Kas Tunai</td>
                            <td class="num"><?= rupiah($totalIn, false) ?></td>
                            <td class="num"><?= rupiah($totalOut, false) ?></td>
                            <td class="num"><?= rupiah($lastBalance, false) ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                <?php endif ?>
            </table>
        </div>

        <!-- Mobile Card List -->
        <div class="md:hidden divide-y divide-border">
            <?php foreach ($rows as $r): ?>
                <a href="<?= site_url('transaksi/' . (int) $r['id']) ?>" class="block p-3.5 hover:bg-muted/30">
                    <div class="flex items-center justify-between text-xs text-muted-foreground">
                        <span class="font-semibold text-foreground tabular-nums"><?= esc($r['doc_no'] ?: '-') ?></span>
                        <span class="tabular-nums"><?= esc(tgl_indo($r['txn_date'])) ?></span>
                    </div>
                    <p class="text-xs mt-1"><?= esc($r['description']) ?></p>
                    <div class="flex items-center justify-between mt-2 text-xs tabular-nums">
                        <span class="<?= $r['masuk'] !== null ? 'text-success' : 'text-foreground' ?> font-semibold">
                            <?= $r['masuk'] !== null ? '+ ' . rupiah($r['masuk']) : '- ' . rupiah($r['keluar']) ?>
                        </span>
                        <span class="text-muted-foreground">Saldo: <strong class="text-foreground"><?= rupiah($r['saldo']) ?></strong></span>
                    </div>
                </a>
            <?php endforeach ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
