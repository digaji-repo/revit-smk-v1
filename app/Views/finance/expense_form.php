<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<?php
$defaultDate = date('Y-m-d');
if ($openPeriods !== []) {
    $latest = $openPeriods[0];
    $ym     = sprintf('%04d-%02d', (int) $latest['year'], (int) $latest['month']);
    if (! str_starts_with($defaultDate, $ym)) {
        $defaultDate = $ym . '-01';
    }
}
$firstCatId = (int) ($categories[0]['id'] ?? 1);
?>

<div class="space-y-5"
     x-data="{
         txnDate: '<?= esc($defaultDate, 'js') ?>',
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
                 else this.taxError = data.error || 'Gagal menghitung pratinjau pajak.';
             } catch (e) {
                 this.taxError = 'Gagal terhubung ke layanan hitung pajak.';
             } finally {
                 this.taxLoading = false;
             }
         }
     }">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Catat Belanja Tunai (BKT)</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Saldo kas tunai tersedia: <strong class="text-foreground tabular-nums"><?= rupiah($cashBalance) ?></strong> · Input harga otomatis ternormalisasi Rupiah.</p>
        </div>
        <a href="<?= site_url('bkt') ?>" class="btn btn-secondary btn-sm">Kembali ke BKT</a>
    </div>

    <form action="<?= site_url('bkt/store') ?>" method="post" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <?= csrf_field() ?>

        <div class="lg:col-span-2 space-y-5">
            <div class="card p-5 space-y-4">
                <h2 class="text-sm font-semibold">1. Informasi Transaksi</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="form-label">Tanggal Transaksi *</label>
                        <input type="date" name="txn_date" x-model="txnDate" @change="fetchTaxPreview()" required class="form-input tabular-nums">
                    </div>
                    <div>
                        <label class="form-label">Jenis Transaksi</label>
                        <select name="txn_type" class="form-select">
                            <option value="expense">Belanja Tunai (Bahan/Alat/Operasional)</option>
                            <option value="payroll">Upah Tenaga Kerja</option>
                            <option value="honorarium">Honor Panitia</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Penerima / Toko (Profil Pajak)</label>
                        <select name="payee_id" x-model="payeeId" @change="fetchTaxPreview()" class="form-select">
                            <option value="">-- Tanpa Toko / Umum --</option>
                            <?php foreach ($payees as $p): ?>
                                <option value="<?= (int) $p['id'] ?>">
                                    <?= esc($p['name']) ?> (<?= esc($p['kind']) ?>, <?= ! empty($p['has_npwp']) ? 'NPWP' : 'Non-NPWP' ?>)
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label">Uraian Belanja / Kuitansi *</label>
                    <input type="text" name="description" required class="form-input" placeholder="Contoh: Pembayaran Material dari toko Tb. Sejahtera">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="form-label">Unggah Scan Nota / Bukti (JPG, PNG, PDF maks. 10 MB)</label>
                        <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-input py-1.5 text-xs">
                    </div>
                    <div>
                        <label class="form-label">Catatan Internal (Opsional)</label>
                        <input type="text" name="notes" class="form-input">
                    </div>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="px-5 py-3.5 border-b border-border flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold">2. Rincian Barang / Jasa (BR-04)</h2>
                        <p class="text-[11px] text-muted-foreground">Harga satuan otomatis diformat Rupiah (`Rp 1.234.567`).</p>
                    </div>
                    <button type="button" @click="addRow()" class="btn btn-outline btn-sm h-8"><?= lucide('plus', 14) ?> Tambah Baris</button>
                </div>

                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="min-w-[180px]">Nama Barang / Uraian *</th>
                                <th class="w-20">Jumlah</th>
                                <th class="w-20">Satuan</th>
                                <th class="w-40 text-right">Harga Satuan (Rp)</th>
                                <th class="w-32">Kategori *</th>
                                <th class="w-32 text-right">Subtotal</th>
                                <th class="w-12 text-center">Aset</th>
                                <th class="w-10"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(it, idx) in items" :key="idx">
                                <tr>
                                    <td>
                                        <input type="text" name="item_name[]" x-model="it.item_name" required @keydown.enter.prevent="addRow()" placeholder="Semen 50 kg..." class="form-input h-8 text-xs">
                                        <?php if ($rpdItems !== []): ?>
                                            <select name="item_rpd_item_id[]" x-model="it.rpd_item_id" class="form-select h-7 text-[11px] mt-1 text-muted-foreground">
                                                <option value="">-- Tautkan Pos RPD (opsional) --</option>
                                                <?php foreach ($rpdItems as $ri): ?>
                                                    <option value="<?= (int) $ri['id'] ?>"><?= esc(($ri['code'] ? $ri['code'] . ' - ' : '') . $ri['description']) ?></option>
                                                <?php endforeach ?>
                                            </select>
                                        <?php else: ?>
                                            <input type="hidden" name="item_rpd_item_id[]" value="">
                                        <?php endif ?>
                                    </td>
                                    <td><input type="text" name="item_qty[]" x-model="it.qty" @input="fetchTaxPreview()" required class="form-input h-8 text-xs text-right tabular-nums"></td>
                                    <td><input type="text" name="item_unit[]" x-model="it.unit" placeholder="sak/m3" class="form-input h-8 text-xs"></td>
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
                                    <td class="num font-medium text-xs pt-3" x-text="fmtRp(rowTotal(it))"></td>
                                    <td class="text-center pt-2.5"><input type="checkbox" :name="'item_is_asset[' + idx + ']'" value="1" x-model="it.is_asset"></td>
                                    <td class="pt-2">
                                        <button type="button" @click="removeRow(idx)" class="btn btn-ghost btn-icon h-7 w-7 text-muted-foreground hover:text-destructive"><?= lucide('trash', 14) ?></button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-right">Total Nilai Transaksi</td>
                                <td class="num text-sm" x-text="fmtRp(grandTotal)"></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card p-5 space-y-3 sticky top-20">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold">3. Pratinjau Pajak Otomatis</h2>
                    <span x-show="taxLoading" x-cloak class="text-[11px] text-muted-foreground">Menghitung...</span>
                </div>
                <template x-if="taxError">
                    <div class="rounded-md border border-destructive/40 bg-destructive/10 p-3 text-xs text-destructive" x-text="taxError"></div>
                </template>
                <template x-if="taxLines.length === 0 && !taxError">
                    <div class="rounded-md border border-dashed border-border p-3 text-xs text-muted-foreground text-center">
                        Tidak ada potongan pajak untuk kombinasi saat ini.
                    </div>
                </template>
                <div class="space-y-2.5" x-show="taxLines.length > 0" x-cloak>
                    <template x-for="l in taxLines" :key="l.tax_code">
                        <div class="rounded-md border border-border p-3 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold" x-text="l.tax_code + ' (' + l.rate + '%)'"></span>
                                <span class="font-semibold tabular-nums" x-text="fmtRp(l.tax_amount)"></span>
                            </div>
                            <div class="text-[11px] text-muted-foreground flex justify-between">
                                <span>DPP / Dasar Hitung:</span>
                                <span class="tabular-nums" x-text="fmtRp(l.base_amount)"></span>
                            </div>
                            <details class="pt-1">
                                <summary class="cursor-pointer text-[11px] text-muted-foreground hover:text-foreground">Ganti manual (BR-14)</summary>
                                <div class="mt-2 space-y-1.5">
                                    <input type="hidden" name="tax_override_code[]" :value="l.tax_code">
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-xs text-muted-foreground">Rp</span>
                                        <input type="text" inputmode="decimal" :value="l.override_display" @input="onOverrideInput(l, $event)" placeholder="Nominal pengganti" class="form-input h-8 pl-8 text-xs text-right tabular-nums">
                                        <input type="hidden" name="tax_override_amount[]" :value="l.override_amount">
                                    </div>
                                    <input type="text" name="tax_override_reason[]" x-model="l.override_reason" placeholder="Alasan wajib diisi..." class="form-input h-8 text-xs">
                                </div>
                            </details>
                        </div>
                    </template>
                </div>

                <div class="border-t border-border pt-3 space-y-2">
                    <div class="flex justify-between text-xs">
                        <span class="text-muted-foreground">Total Transaksi</span>
                        <span class="font-semibold tabular-nums" x-text="fmtRp(grandTotal)"></span>
                    </div>
                    <button type="submit" name="save_mode" value="post" class="btn btn-primary w-full"><?= lucide('check', 15) ?> Simpan & Posting ke BKT</button>
                    <button type="submit" name="save_mode" value="draft" class="btn btn-outline w-full btn-sm">Simpan sebagai Draft</button>
                </div>
            </div>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
