<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php
$defaultDate = date('Y-m-d');
if (! empty($openPeriods)) {
    $latest = $openPeriods[0];
    $ym     = sprintf('%04d-%02d', (int) $latest['year'], (int) $latest['month']);
    if (! str_starts_with($defaultDate, $ym)) {
        $defaultDate = $ym . '-01';
    }
}
$firstCatId = (int) ($categories[0]['id'] ?? 1);
?>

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
                <!-- Modal CRUD Catat Belanja Tunai (Level 1) + Preview Modal Bertingkat (Level 2) -->
                <div x-data="{
                         ...modalSheet(false),
                         txnDate: '<?= esc($defaultDate, 'js') ?>',
                         description: '',
                         payeeId: '',
                         items: [{ item_name: '', qty: '1', unit: 'bh', unit_price_display: '', unit_price_raw: '0', category_id: '<?= $firstCatId ?>', is_asset: false, rpd_item_id: '' }],
                         taxLines: [],
                         taxError: '',
                         taxLoading: false,
                         addRow() {
                             const lastCat = this.items.length ? this.items[this.items.length - 1].category_id : '<?= $firstCatId ?>';
                             this.items.push({ item_name: '', qty: '1', unit: 'bh', unit_price_display: '', unit_price_raw: '0', category_id: lastCat, is_asset: false, rpd_item_id: '' });
                         },
                         removeRow(i) {
                             if (this.items.length > 1) { this.items.splice(i, 1); this.fetchTaxPreview(); }
                         },
                         onPriceInput(it, e) {
                             const res = window.normalizeRupiah(e.target.value);
                             it.unit_price_display = res.display;
                             it.unit_price_raw = res.raw || '0';
                             e.target.value = res.display;
                             this.fetchTaxPreview();
                         },
                         onOverrideInput(l, e) {
                             const res = window.normalizeRupiah(e.target.value);
                             l.override_display = res.display;
                             l.override_amount = res.raw;
                             e.target.value = res.display;
                         },
                         parseQty(s) {
                             const n = parseFloat(String(s || '0').replace(',', '.'));
                             return isNaN(n) ? 0 : n;
                         },
                         rowTotal(it) {
                             const p = parseFloat(it.unit_price_raw || '0') || 0;
                             return Math.round(this.parseQty(it.qty) * p * 100) / 100;
                         },
                         get grandTotal() {
                             return Math.round(this.items.reduce((acc, it) => acc + this.rowTotal(it), 0) * 100) / 100;
                         },
                         fmtRp(v) {
                             return 'Rp ' + Number(v || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                         },
                         async fetchTaxPreview() {
                             const total = this.grandTotal;
                             const uniqueCats = [...new Set(this.items.map(i => i.category_id).filter(Boolean))];
                             if (total <= 0 || uniqueCats.length !== 1 || !this.txnDate) {
                                 this.taxLines = []; this.taxError = ''; return;
                             }
                             this.taxLoading = true;
                             this.taxError = '';
                             try {
                                 const qs = new URLSearchParams({ txn_date: this.txnDate, amount: total.toFixed(2), category_id: uniqueCats[0], payee_id: this.payeeId || '' });
                                 const res = await fetch('<?= site_url('api/tax/preview') ?>?' + qs.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                                 const data = await res.json();
                                 if (data.ok) this.taxLines = data.lines.map(l => ({ ...l, override_display: '', override_amount: '', override_reason: '' }));
                                 else this.taxError = data.error || 'Gagal menghitung pajak.';
                             } catch (e) {
                                 this.taxError = 'Gagal terhubung ke layanan hitung pajak.';
                             } finally {
                                 this.taxLoading = false;
                             }
                         },
                         openNestedPreview() {
                             const rowsHtml = this.items.filter(i => i.item_name.trim()).map((it, idx) =>
                                 `<tr><td>${idx+1}</td><td>${it.item_name}</td><td class='num'>${it.qty} ${it.unit}</td><td class='num'>${this.fmtRp(parseFloat(it.unit_price_raw||0))}</td><td class='num font-medium'>${this.fmtRp(this.rowTotal(it))}</td></tr>`
                             ).join('');
                             const taxHtml = this.taxLines.length
                                 ? this.taxLines.map(l => `<div class='flex justify-between py-1 border-b border-border/60'><span>${l.tax_code} (${l.rate}%) — DPP ${this.fmtRp(l.base_amount)}</span><strong class='tabular-nums'>${this.fmtRp(l.override_amount || l.tax_amount)}</strong></div>`).join('')
                                 : '<p class=\"text-muted-foreground\">Tidak ada potongan pajak.</p>';
                             const html = `
                                 <div class='space-y-4 text-xs'>
                                     <div class='rounded-md border border-border p-3 bg-card grid grid-cols-2 gap-2'>
                                         <div><span class='text-muted-foreground block'>Tanggal</span><strong>${this.txnDate}</strong></div>
                                         <div><span class='text-muted-foreground block'>Total Transaksi</span><strong class='text-base tabular-nums'>${this.fmtRp(this.grandTotal)}</strong></div>
                                         <div class='col-span-2'><span class='text-muted-foreground block'>Uraian</span><strong>${this.description || '(Belum diisi)'}</strong></div>
                                     </div>
                                     <div class='card overflow-hidden'><div class='table-scroll max-h-60'><table class='data-table'><thead><tr><th>#</th><th>Barang</th><th class='text-right'>Qty</th><th class='text-right'>Harga</th><th class='text-right'>Subtotal</th></tr></thead><tbody>${rowsHtml || '<tr><td colspan=\"5\" class=\"text-center py-4 text-muted-foreground\">Belum ada barang diisi</td></tr>'}</tbody></table></div></div>
                                     <div class='rounded-md border border-border p-3 bg-card space-y-1'><p class='font-semibold mb-1'>Rincian Pajak Otomatis</p>${taxHtml}</div>
                                 </div>`;
                             Alpine.store('previewModal').openHtml('Pratinjau Belanja Tunai (Sebelum Posting)', html);
                         }
                     }">
                    <button type="button" @click="show()" class="btn btn-primary btn-sm h-9">
                        <?= lucide('plus', 15) ?> <span>Catat Belanja Tunai</span>
                    </button>

                    <!-- Modal Level 1 -->
                    <div x-show="open" x-cloak @keydown.escape.window="close()"
                         class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/60 p-0 md:p-4">
                        <div @click.outside="close()" x-ref="dialog"
                             class="w-full md:max-w-5xl max-h-[94vh] rounded-t-xl md:rounded-lg border border-border bg-card flex flex-col overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-border flex items-center justify-between gap-2 shrink-0">
                                <div>
                                    <h3 class="text-sm font-semibold">Catat Belanja Tunai (BKT)</h3>
                                    <p class="text-[11px] text-muted-foreground">Saldo kas tersedia: <strong class="text-foreground tabular-nums"><?= rupiah($lastBalance) ?></strong> · Input harga otomatis ternormalisasi Rupiah.</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="openNestedPreview()" class="btn btn-outline btn-sm h-8 text-xs">
                                        <?= lucide('eye', 14) ?> Pratinjau (Modal Bertingkat)
                                    </button>
                                    <button type="button" @click="forceClose()" class="btn btn-ghost btn-icon h-8 w-8"><?= lucide('x', 16) ?></button>
                                </div>
                            </div>

                            <form action="<?= site_url('bkt/store') ?>" method="post" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-5 space-y-4">
                                <?= csrf_field() ?>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div>
                                        <label class="form-label">Tanggal Transaksi *</label>
                                        <input type="date" name="txn_date" x-model="txnDate" @change="fetchTaxPreview()" required class="form-input h-9 text-xs tabular-nums">
                                    </div>
                                    <div>
                                        <label class="form-label">Jenis Transaksi</label>
                                        <select name="txn_type" class="form-select h-9 text-xs">
                                            <option value="expense">Belanja Tunai (Bahan/Alat/Operasional)</option>
                                            <option value="payroll">Upah Tenaga Kerja</option>
                                            <option value="honorarium">Honor Panitia</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label">Penerima / Toko (Profil Pajak)</label>
                                        <select name="payee_id" x-model="payeeId" @change="fetchTaxPreview()" class="form-select h-9 text-xs">
                                            <option value="">-- Tanpa Toko / Umum --</option>
                                            <?php foreach ($payees as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>">
                                                    <?= esc($p['name']) ?> (<?= esc($p['kind']) ?>, <?= ! empty($p['has_npwp']) ? 'NPWP' : 'Non-NPWP' ?>)
                                                </option>
                                            <?php endforeach ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div class="md:col-span-2">
                                        <label class="form-label">Uraian Belanja / Kuitansi *</label>
                                        <input type="text" name="description" x-model="description" required class="form-input h-9 text-xs" placeholder="Contoh: Pembayaran Material dari Tb. Sejahtera">
                                    </div>
                                    <div>
                                        <label class="form-label">Scan Nota / Bukti (JPG/PNG/PDF)</label>
                                        <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-input h-9 py-1.5 text-xs">
                                    </div>
                                </div>

                                <!-- Editor Rincian Barang dengan Input Rupiah Ternormalisasi -->
                                <div class="card overflow-hidden">
                                    <div class="px-4 py-2.5 border-b border-border flex items-center justify-between">
                                        <span class="text-xs font-semibold">Rincian Barang (BR-04)</span>
                                        <button type="button" @click="addRow()" class="btn btn-outline btn-sm h-7 text-xs"><?= lucide('plus', 13) ?> Tambah Baris</button>
                                    </div>
                                    <div class="table-scroll max-h-60">
                                        <table class="data-table">
                                            <thead>
                                                <tr>
                                                    <th class="min-w-[180px]">Nama Barang *</th>
                                                    <th class="w-20">Qty</th>
                                                    <th class="w-20">Satuan</th>
                                                    <th class="w-40 text-right">Harga Satuan (Rp)</th>
                                                    <th class="w-32">Kategori *</th>
                                                    <th class="w-32 text-right">Subtotal</th>
                                                    <th class="w-12 text-center">Aset</th>
                                                    <th class="w-9"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="(it, idx) in items" :key="idx">
                                                    <tr>
                                                        <td>
                                                            <input type="text" name="item_name[]" x-model="it.item_name" required @keydown.enter.prevent="addRow()" placeholder="Nama barang..." class="form-input h-8 text-xs">
                                                            <input type="hidden" name="item_rpd_item_id[]" :value="it.rpd_item_id">
                                                        </td>
                                                        <td><input type="text" name="item_qty[]" x-model="it.qty" @input="fetchTaxPreview()" required class="form-input h-8 text-xs text-right tabular-nums"></td>
                                                        <td><input type="text" name="item_unit[]" x-model="it.unit" class="form-input h-8 text-xs"></td>
                                                        <td>
                                                            <div class="relative">
                                                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2 text-[11px] text-muted-foreground">Rp</span>
                                                                <input type="text" inputmode="decimal" :value="it.unit_price_display" @input="onPriceInput(it, $event)" required placeholder="0" class="form-input h-8 pl-7 text-xs text-right tabular-nums">
                                                                <input type="hidden" name="item_unit_price[]" :value="it.unit_price_raw">
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <select name="item_category_id[]" x-model="it.category_id" @change="fetchTaxPreview()" class="form-select h-8 text-xs">
                                                                <?php foreach ($categories as $c): ?>
                                                                    <option value="<?= (int) $c['id'] ?>"><?= esc($c['code']) ?> - <?= esc($c['name']) ?></option>
                                                                <?php endforeach ?>
                                                            </select>
                                                        </td>
                                                        <td class="num text-xs font-medium pt-3" x-text="fmtRp(rowTotal(it))"></td>
                                                        <td class="text-center pt-2.5"><input type="checkbox" :name="'item_is_asset[' + idx + ']'" value="1" x-model="it.is_asset"></td>
                                                        <td class="pt-1.5">
                                                            <button type="button" @click="removeRow(idx)" class="btn btn-ghost btn-icon h-7 w-7 text-muted-foreground hover:text-destructive"><?= lucide('trash', 13) ?></button>
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td colspan="5" class="text-right">Total Transaksi</td>
                                                    <td class="num text-xs" x-text="fmtRp(grandTotal)"></td>
                                                    <td colspan="2"></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>

                                <!-- Pratinjau Pajak Otomatis -->
                                <div class="rounded-md border border-border p-3.5 bg-muted/20 space-y-2 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold">Pratinjau Pajak Otomatis (TaxCalculator)</span>
                                        <span x-show="taxLoading" x-cloak class="text-muted-foreground">Menghitung...</span>
                                    </div>
                                    <template x-if="taxError"><p class="text-destructive" x-text="taxError"></p></template>
                                    <template x-if="taxLines.length === 0 && !taxError">
                                        <p class="text-muted-foreground">Belum ada potongan pajak (di bawah ambang Rp 2.000.000 atau penerima belum dipilih).</p>
                                    </template>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2" x-show="taxLines.length > 0" x-cloak>
                                        <template x-for="l in taxLines" :key="l.tax_code">
                                            <div class="rounded border border-border bg-card p-2.5 space-y-1">
                                                <div class="flex justify-between">
                                                    <strong x-text="l.tax_code + ' (' + l.rate + '%)'"></strong>
                                                    <strong class="tabular-nums" x-text="fmtRp(l.tax_amount)"></strong>
                                                </div>
                                                <div class="text-[11px] text-muted-foreground">DPP: <span class="tabular-nums" x-text="fmtRp(l.base_amount)"></span></div>
                                                <details>
                                                    <summary class="cursor-pointer text-[11px] text-muted-foreground hover:text-foreground">Override manual (BR-14)</summary>
                                                    <div class="mt-1.5 space-y-1">
                                                        <input type="hidden" name="tax_override_code[]" :value="l.tax_code">
                                                        <div class="relative">
                                                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2 text-[11px] text-muted-foreground">Rp</span>
                                                            <input type="text" inputmode="decimal" :value="l.override_display" @input="onOverrideInput(l, $event)" placeholder="Nominal pengganti" class="form-input h-7 pl-7 text-xs text-right tabular-nums">
                                                            <input type="hidden" name="tax_override_amount[]" :value="l.override_amount">
                                                        </div>
                                                        <input type="text" name="tax_override_reason[]" x-model="l.override_reason" placeholder="Alasan wajib diisi..." class="form-input h-7 text-xs">
                                                    </div>
                                                </details>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-border">
                                    <button type="button" @click="forceClose()" class="btn btn-secondary btn-sm">Batal</button>
                                    <div class="flex items-center gap-2">
                                        <button type="submit" name="save_mode" value="draft" class="btn btn-outline btn-sm">Simpan Draft</button>
                                        <button type="submit" name="save_mode" value="post" class="btn btn-primary btn-sm"><?= lucide('check', 14) ?> Simpan & Posting BKT</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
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
            <div class="table-scroll max-h-64">
                <table class="data-table">
                    <thead>
                        <tr><th>Tanggal</th><th>No. Bukti</th><th>Uraian</th><th>Pembuat</th><th class="text-right">Jumlah</th><th class="w-32">Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($drafts as $d): ?>
                            <tr>
                                <td class="tabular-nums"><?= esc(tgl_indo($d['txn_date'])) ?></td>
                                <td class="font-medium"><?= esc($d['doc_no']) ?></td>
                                <td>
                                    <button type="button" @click="$store.detailDrawer.openUrl('<?= site_url('transaksi/' . (int) $d['id'] . '/drawer') ?>', '<?= esc($d['doc_no'] ?: 'Draft #' . $d['id'], 'js') ?>', '<?= esc(tgl_indo($d['txn_date'], true), 'js') ?>')"
                                            class="text-left hover:underline font-medium"><?= esc($d['description']) ?></button>
                                </td>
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

    <!-- Tabel BKT Desktop dengan Scroll + SlideOver Detail + Modal Bertingkat Kuitansi -->
    <div class="card overflow-hidden">
        <div class="hidden md:block table-scroll">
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
                                <button type="button"
                                        @click="$store.detailDrawer.openUrl('<?= site_url('transaksi/' . $tid . '/drawer') ?>', 'Detail <?= esc($r['doc_no'] ?: '#' . $tid, 'js') ?>', '<?= esc(tgl_indo($r['txn_date'], true), 'js') ?>')"
                                        class="underline decoration-dotted hover:decoration-solid text-left">
                                    <?= esc($r['doc_no'] ?: '-') ?>
                                </button>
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
                                    <button type="button" @click="open = !open" class="text-[11px] text-muted-foreground hover:text-foreground underline mt-1 inline-flex items-center gap-1">
                                        <span x-text="open ? 'Sembunyikan rincian (<?= count($items) ?>)' : 'Lihat rincian barang (<?= count($items) ?>)'"></span>
                                    </button>
                                    <div x-show="open" x-cloak class="mt-2 rounded border border-border bg-muted/40 p-2 text-xs space-y-1">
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
                                <button type="button"
                                        @click="$store.detailDrawer.openUrl('<?= site_url('transaksi/' . $tid . '/drawer') ?>', 'Detail <?= esc($r['doc_no'] ?: '#' . $tid, 'js') ?>', '<?= esc(tgl_indo($r['txn_date'], true), 'js') ?>')"
                                        class="btn btn-ghost btn-sm h-7 px-2" title="Detail (Slide-Over)"><?= lucide('eye', 14) ?></button>
                                <?php if ($r['direction'] === 'OUT'): ?>
                                    <button type="button"
                                            @click="$store.previewModal.openIframe('Pratinjau Kuitansi <?= esc($r['doc_no'], 'js') ?>', '<?= site_url('kuitansi/' . $tid) ?>')"
                                            class="btn btn-ghost btn-sm h-7 px-2" title="Pratinjau Kuitansi"><?= lucide('receipt', 14) ?></button>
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

        <!-- Mobile Card List (klik buka Slide-Over Detail) -->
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
                        <span class="<?= $r['masuk'] !== null ? 'text-success' : 'text-foreground' ?> font-semibold">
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
