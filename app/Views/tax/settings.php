<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Pengaturan Aturan Pajak (Dinamis)</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Tarif pajak tersimpan sebagai data bertanggal (BR-13). Aturan yang sudah dipakai transaksi tidak diubah — buat versi baru untuk mengubah tarif.</p>
        </div>
        <?php if ($can('tax.rules.manage')): ?>
            <div x-data="modalSheet(false)">
                <button type="button" @click="show()" class="btn btn-primary btn-sm"><?= lucide('plus', 15) ?> Tambah / Versi Baru Aturan</button>
                <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                    <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-xl rounded-t-xl md:rounded-lg border border-border bg-card p-5 max-h-[90vh] overflow-y-auto">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-semibold">Buat Aturan Pajak Baru</h3>
                            <button type="button" @click="close()" class="btn btn-ghost btn-icon h-7 w-7"><?= lucide('x', 15) ?></button>
                        </div>
                        <form action="<?= site_url('pengaturan/pajak/rule') ?>" method="post" class="space-y-3">
                            <?= csrf_field() ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Jenis Pajak *</label>
                                    <select name="tax_type_id" required class="form-select">
                                        <?php foreach ($types as $t): ?>
                                            <option value="<?= (int) $t['id'] ?>"><?= esc($t['code']) ?> — <?= esc($t['name']) ?></option>
                                        <?php endforeach ?>
                                    </select>
                                </div>
                                <div><label class="form-label">Kode Aturan (Unik) *</label><input type="text" name="code" required class="form-input font-mono text-xs" placeholder="PPN_12_2027"></div>
                            </div>
                            <div><label class="form-label">Nama Aturan *</label><input type="text" name="name" required class="form-input" placeholder="PPN 12% DPP Nilai Lain"></div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div class="col-span-2">
                                    <label class="form-label">Metode Hitung *</label>
                                    <select name="method" class="form-select text-xs">
                                        <option value="extract_from_inclusive">extract_from_inclusive (11/111)</option>
                                        <option value="percent_of_dpp">percent_of_dpp (% x DPP)</option>
                                        <option value="percent_of_gross">percent_of_gross (% x Bruto)</option>
                                        <option value="dpp_nilai_lain">dpp_nilai_lain (% x faktor x DPP)</option>
                                        <option value="fixed">fixed (Nominal tetap)</option>
                                        <option value="tiered">tiered (Bertingkat)</option>
                                    </select>
                                </div>
                                <div><label class="form-label">Tarif (%) *</label><input type="text" name="rate" required value="11" class="form-input text-right tabular-nums"></div>
                                <div><label class="form-label">Faktor</label><input type="text" name="factor" value="1" class="form-input text-right tabular-nums"></div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <?= view_cell('App\Cells\MoneyInputCell', ['name' => 'min_amount', 'label' => 'Ambang Minimal (>)', 'value' => '2000000']) ?>
                                <div><label class="form-label">Berlaku Mulai *</label><input type="date" name="valid_from" required value="<?= date('Y-m-d') ?>" class="form-input"></div>
                                <div><label class="form-label">Prioritas</label><input type="number" name="priority" value="100" class="form-input tabular-nums"></div>
                            </div>
                            <div>
                                <label class="form-label">Menggantikan Aturan Lama (Opsional — BR-13 otomatis set valid_to)</label>
                                <select name="replaces_rule_id" class="form-select text-xs">
                                    <option value="">-- Tidak menggantikan aturan lama --</option>
                                    <?php foreach ($rules as $rl): ?>
                                        <option value="<?= (int) $rl['id'] ?>"><?= esc($rl['code']) ?> — <?= esc($rl['name']) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Kondisi (JSON)</label>
                                <input type="text" name="conditions" value='{"category":["b","c","d"],"payee_kind":["toko"]}' class="form-input font-mono text-xs">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div><label class="form-label">Dasar Hukum / Catatan</label><input type="text" name="source_note" class="form-input" placeholder="PMK / Konfirmasi KPP"></div>
                                <div><label class="form-label">Dikonfirmasi Oleh</label><input type="text" name="confirmed_by" class="form-input" placeholder="Kosongkan jika perlu konfirmasi"></div>
                            </div>
                            <label class="flex items-center gap-2 text-xs">
                                <input type="checkbox" name="is_active" value="1" checked>
                                <span>Aktifkan aturan segera</span>
                            </label>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan Aturan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif ?>
    </div>

    <!-- Simulator Hitung Pajak -->
    <div class="card p-5 space-y-4">
        <div>
            <h2 class="text-sm font-semibold">Simulator Pratinjau Hitung Pajak</h2>
            <p class="text-xs text-muted-foreground">Uji aturan yang aktif untuk tanggal, nilai, kategori, dan profil NPWP tertentu sebelum mengaktifkan tarif baru.</p>
        </div>
        <form method="get" class="grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
            <input type="hidden" name="simulate" value="1">
            <div><label class="form-label">Tanggal</label><input type="date" name="sim_date" value="<?= esc($simInput['txn_date']) ?>" class="form-input h-9 text-xs"></div>
            <div><label class="form-label">Nilai Kuitansi (Rp)</label><input type="text" name="sim_amount" value="<?= esc($simInput['amount']) ?>" class="form-input h-9 text-xs text-right tabular-nums"></div>
            <div>
                <label class="form-label">Kategori</label>
                <select name="sim_category" class="form-select h-9 text-xs">
                    <option value="a" <?= $simInput['category'] === 'a' ? 'selected' : '' ?>>a - Upah</option>
                    <option value="b" <?= $simInput['category'] === 'b' ? 'selected' : '' ?>>b - Bahan</option>
                    <option value="c" <?= $simInput['category'] === 'c' ? 'selected' : '' ?>>c - Alat</option>
                    <option value="d" <?= $simInput['category'] === 'd' ? 'selected' : '' ?>>d - Operasional</option>
                </select>
            </div>
            <div>
                <label class="form-label">Jenis Penerima</label>
                <select name="sim_payee_kind" class="form-select h-9 text-xs">
                    <option value="toko" <?= $simInput['payee_kind'] === 'toko' ? 'selected' : '' ?>>Toko</option>
                    <option value="jasa" <?= $simInput['payee_kind'] === 'jasa' ? 'selected' : '' ?>>Jasa / Sewa Alat</option>
                    <option value="tenaga_ahli" <?= $simInput['payee_kind'] === 'tenaga_ahli' ? 'selected' : '' ?>>Tenaga Ahli</option>
                    <option value="panitia" <?= $simInput['payee_kind'] === 'panitia' ? 'selected' : '' ?>>Panitia</option>
                </select>
            </div>
            <div>
                <label class="form-label">NPWP</label>
                <select name="sim_npwp" class="form-select h-9 text-xs">
                    <option value="1" <?= $simInput['has_npwp'] ? 'selected' : '' ?>>Ber-NPWP</option>
                    <option value="0" <?= ! $simInput['has_npwp'] ? 'selected' : '' ?>>Tanpa NPWP</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm h-9">Uji Hitung</button>
        </form>

        <?php if ($simError): ?>
            <?= view_cell('App\Cells\AlertCell', ['type' => 'destructive', 'title' => 'Bentrok / Galat Aturan', 'message' => $simError]) ?>
        <?php elseif ($simResult !== null): ?>
            <div class="rounded-md border border-border bg-muted/30 p-3 text-xs space-y-1.5">
                <?php if ($simResult === []): ?>
                    <p class="text-muted-foreground">Hasil: <strong>Rp 0,00</strong> (tidak ada aturan pajak yang cocok untuk kombinasi ini).</p>
                <?php else: ?>
                    <?php foreach ($simResult as $sr): ?>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span><strong><?= esc($sr['tax_code']) ?></strong> (<?= esc($sr['rule_snapshot']['code']) ?>, tarif <?= esc($sr['rate']) ?>%) — Dasar/DPP: <span class="tabular-nums"><?= rupiah($sr['base_amount']) ?></span></span>
                            <strong class="text-primary tabular-nums"><?= rupiah($sr['tax_amount']) ?></strong>
                        </div>
                    <?php endforeach ?>
                <?php endif ?>
            </div>
        <?php endif ?>
    </div>

    <!-- Daftar Aturan Pajak -->
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Jenis & Kode</th>
                        <th>Nama & Catatan</th>
                        <th>Metode & Tarif</th>
                        <th class="text-right">Ambang (&gt;)</th>
                        <th>Masa Berlaku</th>
                        <th>Status</th>
                        <?php if ($can('tax.rules.manage')): ?><th class="w-40">Aksi</th><?php endif ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rules as $rl): ?>
                        <tr>
                            <td class="whitespace-nowrap">
                                <span class="badge badge-primary"><?= esc($rl['tax_code']) ?></span>
                                <div class="font-mono text-[11px] text-muted-foreground mt-1"><?= esc($rl['code']) ?></div>
                            </td>
                            <td class="max-w-sm">
                                <div class="font-medium"><?= esc($rl['name']) ?></div>
                                <div class="text-[11px] text-muted-foreground font-mono mt-0.5"><?= esc((string) $rl['conditions']) ?></div>
                                <?php if (! empty($rl['source_note'])): ?>
                                    <p class="text-[11px] text-muted-foreground mt-0.5"><?= esc($rl['source_note']) ?></p>
                                <?php endif ?>
                            </td>
                            <td class="text-xs whitespace-nowrap">
                                <div class="font-semibold tabular-nums"><?= esc((string) $rl['rate']) ?>% <?= (float) $rl['factor'] !== 1.0 ? '× ' . esc((string) $rl['factor']) : '' ?></div>
                                <div class="text-[11px] text-muted-foreground"><?= esc($rl['method']) ?></div>
                            </td>
                            <td class="num text-xs"><?= rupiah($rl['min_amount'], false) ?></td>
                            <td class="text-xs tabular-nums whitespace-nowrap">
                                <?= esc($rl['valid_from']) ?> s.d. <?= esc($rl['valid_to'] ?: 'Sekarang') ?>
                                <div class="text-[11px] text-muted-foreground">Dipakai: <?= (int) $rl['usage_count'] ?> trx</div>
                            </td>
                            <td class="space-y-1">
                                <div><?= view_cell('App\Cells\BadgeCell', ['status' => (int) $rl['is_active'] ? 'active' : 'inactive']) ?></div>
                                <?php if (! empty($rl['needs_confirmation'])): ?>
                                    <div><?= view_cell('App\Cells\BadgeCell', ['status' => 'confirm']) ?></div>
                                <?php else: ?>
                                    <div class="text-[10px] text-success">Dikonfirmasi: <?= esc($rl['confirmed_by'] ?: '-') ?></div>
                                <?php endif ?>
                            </td>
                            <?php if ($can('tax.rules.manage')): ?>
                                <td class="space-y-1">
                                    <form action="<?= site_url('pengaturan/pajak/rule/' . (int) $rl['id'] . '/toggle') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm h-7 text-xs w-full">
                                            <?= (int) $rl['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                    <?php if (! empty($rl['needs_confirmation'])): ?>
                                        <form action="<?= site_url('pengaturan/pajak/rule/' . (int) $rl['id'] . '/confirm') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-secondary btn-sm h-7 text-xs w-full">Tandai Terkonfirmasi</button>
                                        </form>
                                    <?php endif ?>
                                </td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
