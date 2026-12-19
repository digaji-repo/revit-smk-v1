<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Master Penerima / Toko & Profil Pajak</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Status NPWP, jenis penyedia, dan golongan pajak digunakan otomatis oleh mesin pajak.</p>
        </div>
        <?php if ($can('master.write')): ?>
            <div x-data="modalSheet(false)">
                <button type="button" @click="show()" class="btn btn-primary btn-sm">
                    <?= lucide('plus', 15) ?> <span>Tambah Penerima</span>
                </button>
                <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                    <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-lg rounded-t-xl md:rounded-lg border border-border bg-card p-5 max-h-[90vh] overflow-y-auto">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-semibold">Tambah Penerima / Toko</h3>
                            <button type="button" @click="close()" class="btn btn-ghost btn-icon h-7 w-7"><?= lucide('x', 15) ?></button>
                        </div>
                        <form action="<?= site_url('master/penerima') ?>" method="post" class="space-y-3">
                            <?= csrf_field() ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div><label class="form-label">Nama Toko / Penerima *</label><input type="text" name="name" required class="form-input"></div>
                                <div><label class="form-label">Nama Pemilik Toko</label><input type="text" name="owner_name" class="form-input"></div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Jenis *</label>
                                    <select name="kind" class="form-select">
                                        <option value="toko">Toko / Material</option>
                                        <option value="jasa">Jasa / Sewa Alat / Katering</option>
                                        <option value="tenaga_ahli">Tenaga Ahli (Perencana/Pengawas)</option>
                                        <option value="pekerja">Pekerja / Tukang</option>
                                        <option value="panitia">Panitia P2SP</option>
                                        <option value="lainnya">Lainnya</option>
                                    </select>
                                </div>
                                <div><label class="form-label">NIK / KTP</label><input type="text" name="nik" class="form-input tabular-nums"></div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div><label class="form-label">NPWP</label><input type="text" name="npwp" class="form-input tabular-nums" placeholder="00.000.000.0-000.000"></div>
                                <div>
                                    <label class="form-label">Golongan PPh 21 (Opsional)</label>
                                    <select name="tax_group" class="form-select">
                                        <option value="">-- Tidak berlaku --</option>
                                        <option value="PNS_IV">PNS Golongan IV (15%)</option>
                                        <option value="PNS_III">PNS Golongan III (5%)</option>
                                        <option value="NON_PNS">Non-PNS (5% x 50%)</option>
                                    </select>
                                </div>
                            </div>
                            <label class="flex items-center gap-2 text-xs">
                                <input type="checkbox" name="has_npwp" value="1" checked>
                                <span>Memiliki NPWP (tarif pajak normal, bukan tarif ganda)</span>
                            </label>
                            <div><label class="form-label">Alamat</label><textarea name="address" class="form-textarea"></textarea></div>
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

    <form method="get" class="flex items-center gap-2 max-w-md">
        <input type="text" name="q" value="<?= esc($q) ?>" placeholder="Cari nama toko, pemilik, atau NPWP..." class="form-input h-9">
        <button type="submit" class="btn btn-secondary btn-sm h-9">Cari</button>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Penerima / Toko</th>
                        <th>Jenis</th>
                        <th>Pemilik & NIK</th>
                        <th>Status NPWP</th>
                        <th>Golongan</th>
                        <?php if ($can('master.write')): ?><th class="w-20">Aksi</th><?php endif ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payees as $p): ?>
                        <tr>
                            <td>
                                <div class="font-medium"><?= esc($p['name']) ?></div>
                                <?php if (! empty($p['address'])): ?><div class="text-[11px] text-muted-foreground"><?= esc($p['address']) ?></div><?php endif ?>
                            </td>
                            <td><span class="badge badge-neutral"><?= esc($p['kind']) ?></span></td>
                            <td class="text-xs">
                                <div><?= esc($p['owner_name'] ?: '-') ?></div>
                                <div class="text-muted-foreground tabular-nums"><?= esc($p['nik'] ?: '') ?></div>
                            </td>
                            <td>
                                <?php if (! empty($p['has_npwp'])): ?>
                                    <span class="badge badge-success">Ber-NPWP</span>
                                    <div class="text-[11px] text-muted-foreground tabular-nums mt-0.5"><?= esc($p['npwp'] ?: 'Nomor belum diisi') ?></div>
                                <?php else: ?>
                                    <span class="badge badge-warning">Tanpa NPWP</span>
                                <?php endif ?>
                            </td>
                            <td class="text-xs"><?= esc($p['tax_group'] ?: '-') ?></td>
                            <?php if ($can('master.write')): ?>
                                <td>
                                    <div x-data="modalSheet(false)">
                                        <button type="button" @click="show()" class="btn btn-ghost btn-sm h-7 px-2"><?= lucide('pencil', 14) ?></button>
                                        <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                                            <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-lg rounded-t-xl md:rounded-lg border border-border bg-card p-5 max-h-[90vh] overflow-y-auto">
                                                <h3 class="text-sm font-semibold mb-3">Ubah Penerima: <?= esc($p['name']) ?></h3>
                                                <form action="<?= site_url('master/penerima/' . (int) $p['id']) ?>" method="post" class="space-y-3">
                                                    <?= csrf_field() ?>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                        <div><label class="form-label">Nama *</label><input type="text" name="name" value="<?= esc($p['name']) ?>" required class="form-input"></div>
                                                        <div><label class="form-label">Nama Pemilik</label><input type="text" name="owner_name" value="<?= esc($p['owner_name'] ?? '') ?>" class="form-input"></div>
                                                    </div>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                        <div>
                                                            <label class="form-label">Jenis</label>
                                                            <select name="kind" class="form-select">
                                                                <?php foreach (['toko', 'jasa', 'tenaga_ahli', 'pekerja', 'panitia', 'pegawai', 'lainnya'] as $k): ?>
                                                                    <option value="<?= $k ?>" <?= $p['kind'] === $k ? 'selected' : '' ?>><?= esc($k) ?></option>
                                                                <?php endforeach ?>
                                                            </select>
                                                        </div>
                                                        <div><label class="form-label">NIK / KTP</label><input type="text" name="nik" value="<?= esc($p['nik'] ?? '') ?>" class="form-input"></div>
                                                    </div>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                        <div><label class="form-label">NPWP</label><input type="text" name="npwp" value="<?= esc($p['npwp'] ?? '') ?>" class="form-input"></div>
                                                        <div>
                                                            <label class="form-label">Golongan PPh 21</label>
                                                            <select name="tax_group" class="form-select">
                                                                <option value="">-- Tidak berlaku --</option>
                                                                <?php foreach (['PNS_IV', 'PNS_III', 'NON_PNS'] as $tg): ?>
                                                                    <option value="<?= $tg ?>" <?= ($p['tax_group'] ?? '') === $tg ? 'selected' : '' ?>><?= $tg ?></option>
                                                                <?php endforeach ?>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <label class="flex items-center gap-2 text-xs">
                                                        <input type="checkbox" name="has_npwp" value="1" <?= ! empty($p['has_npwp']) ? 'checked' : '' ?>>
                                                        <span>Memiliki NPWP</span>
                                                    </label>
                                                    <div><label class="form-label">Alamat</label><textarea name="address" class="form-textarea"><?= esc($p['address'] ?? '') ?></textarea></div>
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
                    <?php if ($payees === []): ?>
                        <tr><td colspan="6" class="py-8 text-center text-muted-foreground">Belum ada data penerima/toko.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
