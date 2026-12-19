<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Sekolah, Program & Pejabat Penandatangan</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Identitas sekolah aktif, pengaturan format nomor bukti, dan pejabat pada cetakan laporan.</p>
        </div>
        <?php if ($can('schools.manage')): ?>
            <div x-data="modalSheet(false)">
                <button type="button" @click="show()" class="btn btn-primary btn-sm">
                    <?= lucide('plus', 15) ?> <span>Tambah Sekolah</span>
                </button>
                <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                    <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-lg rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm font-semibold">Tambah Sekolah Baru (Multi-Sekolah)</h3>
                            <button type="button" @click="close()" class="btn btn-ghost btn-icon h-7 w-7"><?= lucide('x', 15) ?></button>
                        </div>
                        <form action="<?= site_url('master/sekolah/store') ?>" method="post" class="space-y-3">
                            <?= csrf_field() ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">NPSN *</label>
                                    <input type="text" name="npsn" required class="form-input" placeholder="20329513">
                                </div>
                                <div>
                                    <label class="form-label">Kota Tanda Tangan</label>
                                    <input type="text" name="signature_city" class="form-input" placeholder="Pekalongan">
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Nama Sekolah *</label>
                                <input type="text" name="name" required class="form-input" placeholder="SMK Negeri 3 Pekalongan">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div><label class="form-label">Kecamatan</label><input type="text" name="kecamatan" class="form-input"></div>
                                <div><label class="form-label">Kabupaten/Kota *</label><input type="text" name="kabupaten" required class="form-input"></div>
                                <div><label class="form-label">Provinsi *</label><input type="text" name="provinsi" required class="form-input" value="Jawa Tengah"></div>
                            </div>
                            <div>
                                <label class="form-label">Alamat</label>
                                <textarea name="address" class="form-textarea"></textarea>
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan Sekolah</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Profil Sekolah Aktif -->
        <div class="card p-5 space-y-4">
            <h2 class="text-sm font-semibold">Profil Sekolah Aktif</h2>
            <?php if ($activeSchool): ?>
                <form action="<?= site_url('master/sekolah/update') ?>" method="post" class="space-y-3">
                    <?= csrf_field() ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">NPSN</label>
                            <input type="text" value="<?= esc($activeSchool['npsn']) ?>" disabled class="form-input bg-muted">
                        </div>
                        <div>
                            <label class="form-label">Kota Tanda Tangan</label>
                            <input type="text" name="signature_city" value="<?= esc($activeSchool['signature_city'] ?? '') ?>" class="form-input" <?= $can('master.write') ? '' : 'disabled' ?>>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Nama Sekolah</label>
                        <input type="text" name="name" value="<?= esc($activeSchool['name']) ?>" required class="form-input" <?= $can('master.write') ? '' : 'disabled' ?>>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div><label class="form-label">Kecamatan</label><input type="text" name="kecamatan" value="<?= esc($activeSchool['kecamatan'] ?? '') ?>" class="form-input" <?= $can('master.write') ? '' : 'disabled' ?>></div>
                        <div><label class="form-label">Kabupaten/Kota</label><input type="text" name="kabupaten" value="<?= esc($activeSchool['kabupaten']) ?>" class="form-input" <?= $can('master.write') ? '' : 'disabled' ?>></div>
                        <div><label class="form-label">Provinsi</label><input type="text" name="provinsi" value="<?= esc($activeSchool['provinsi']) ?>" class="form-input" <?= $can('master.write') ? '' : 'disabled' ?>></div>
                    </div>
                    <div>
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea name="address" class="form-textarea" <?= $can('master.write') ? '' : 'disabled' ?>><?= esc($activeSchool['address'] ?? '') ?></textarea>
                    </div>
                    <?php if ($can('master.write')): ?>
                        <div class="flex justify-end"><button type="submit" class="btn btn-primary btn-sm">Simpan Profil Sekolah</button></div>
                    <?php endif ?>
                </form>
            <?php endif ?>
        </div>

        <!-- Program Aktif & Tambah Program -->
        <div class="card p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold">Program Revitalisasi Aktif</h2>
                <?php if ($can('master.write')): ?>
                    <div x-data="modalSheet(false)">
                        <button type="button" @click="show()" class="btn btn-outline btn-sm h-7 text-xs">+ Program Baru</button>
                        <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                            <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-lg rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                                <h3 class="text-sm font-semibold mb-3">Buat Program Baru</h3>
                                <form action="<?= site_url('master/program/store') ?>" method="post" class="space-y-3">
                                    <?= csrf_field() ?>
                                    <div><label class="form-label">Nama Program *</label><input type="text" name="name" required class="form-input" value="Revitalisasi Sekolah <?= date('Y') ?>"></div>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div><label class="form-label">Tahun Anggaran *</label><input type="number" name="fiscal_year" required class="form-input" value="<?= date('Y') ?>"></div>
                                        <?= view_cell('App\Cells\MoneyInputCell', ['name' => 'total_budget', 'label' => 'Total Anggaran *', 'required' => true]) ?>
                                    </div>
                                    <div><label class="form-label">Sumber Dana</label><input type="text" name="funding_source" class="form-input" value="Direktorat PSMP"></div>
                                    <div>
                                        <label class="form-label">Format Nomor Bukti Belanja</label>
                                        <input type="text" name="doc_no_format" class="form-input font-mono text-xs" value="{seq}/BK/{year}">
                                        <p class="text-[11px] text-muted-foreground mt-1">Variabel: <code>{seq}</code> (1,2,..), <code>{seq3}</code> (001,002,..), <code>{year}</code>. Contoh SMK N 3: <code>{seq3}/REVIT.SMKN3PKL/{year}</code></p>
                                    </div>
                                    <div class="flex justify-end gap-2 pt-2">
                                        <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                        <button type="submit" class="btn btn-primary btn-sm">Buat Program</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif ?>
            </div>

            <?php if ($activeProgram): ?>
                <form action="<?= site_url('master/program/update') ?>" method="post" class="space-y-3">
                    <?= csrf_field() ?>
                    <div><label class="form-label">Nama Program</label><input type="text" name="name" value="<?= esc($activeProgram['name']) ?>" required class="form-input" <?= $can('master.write') ? '' : 'disabled' ?>></div>
                    <div><label class="form-label">Nama Panitia (P2SP)</label><input type="text" name="committee_name" value="<?= esc($activeProgram['committee_name'] ?? '') ?>" class="form-input" <?= $can('master.write') ? '' : 'disabled' ?>></div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <?= view_cell('App\Cells\MoneyInputCell', ['name' => 'total_budget', 'label' => 'Pagu Anggaran Total', 'value' => (string) $activeProgram['total_budget'], 'required' => true]) ?>
                        <div><label class="form-label">Sumber Dana</label><input type="text" name="funding_source" value="<?= esc($activeProgram['funding_source'] ?? '') ?>" class="form-input" <?= $can('master.write') ? '' : 'disabled' ?>></div>
                    </div>
                    <div>
                        <label class="form-label">Format Nomor Bukti Belanja</label>
                        <input type="text" name="doc_no_format" value="<?= esc($activeProgram['doc_no_format'] ?? '{seq}/BK/{year}') ?>" class="form-input font-mono text-xs" <?= $can('master.write') ? '' : 'disabled' ?>>
                        <p class="text-[11px] text-muted-foreground mt-1">Gunakan <code>{seq}</code>, <code>{seq3}</code>, dan <code>{year}</code>.</p>
                    </div>
                    <label class="flex items-center gap-2 text-xs">
                        <input type="checkbox" name="require_approval" value="1" <?= ! empty($activeProgram['require_approval']) ? 'checked' : '' ?> <?= $can('master.write') ? '' : 'disabled' ?>>
                        <span>Wajib persetujuan Ketua P2SP sebelum transaksi belanja diposting (Draft → Setujui)</span>
                    </label>
                    <?php if ($can('master.write')): ?>
                        <div class="flex justify-end"><button type="submit" class="btn btn-primary btn-sm">Simpan Program</button></div>
                    <?php endif ?>
                </form>
            <?php else: ?>
                <?= view_cell('App\Cells\EmptyStateCell', ['title' => 'Belum ada program', 'description' => 'Buat program revitalisasi terlebih dahulu untuk mulai mencatat transaksi.']) ?>
            <?php endif ?>
        </div>
    </div>

    <!-- Pejabat Penandatangan -->
    <?php if ($activeProgram): ?>
        <div class="card p-5 space-y-4">
            <div>
                <h2 class="text-sm font-semibold">Pejabat Penandatangan & Pelaksana (<?= esc($activeProgram['name']) ?>)</h2>
                <p class="text-xs text-muted-foreground">Muncul otomatis pada blok tanda tangan Cover, BKU, BKT, Kuitansi, Honor Panitia, dan Laporan Bulanan.</p>
            </div>
            <form action="<?= site_url('master/pejabat/save') ?>" method="post" class="space-y-4">
                <?= csrf_field() ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php
                    $roleLabels = [
                        'kepala_sekolah' => 'Kepala Sekolah (Mengetahui)',
                        'ketua_p2sp'     => 'Ketua P2SP',
                        'bendahara'      => 'Bendahara P2SP',
                        'perencana'      => 'Perencana (Tenaga Ahli)',
                        'pengawas'       => 'Pengawas (Tenaga Ahli)',
                        'pelaksana'      => 'Kepala Pelaksana',
                    ];
                    foreach ($roleLabels as $rKey => $rLabel):
                        $o = $officials[$rKey] ?? ['name' => '', 'nip' => '', 'npwp' => ''];
                    ?>
                        <div class="rounded-md border border-border p-3 space-y-2">
                            <div class="text-xs font-semibold"><?= esc($rLabel) ?></div>
                            <div>
                                <label class="form-label text-[11px]">Nama Lengkap & Gelar</label>
                                <input type="text" name="official_<?= $rKey ?>_name" value="<?= esc($o['name']) ?>" class="form-input h-8 text-xs" <?= $can('master.write') ? '' : 'disabled' ?>>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="form-label text-[11px]">NIP</label>
                                    <input type="text" name="official_<?= $rKey ?>_nip" value="<?= esc($o['nip'] ?? '') ?>" class="form-input h-8 text-xs" <?= $can('master.write') ? '' : 'disabled' ?>>
                                </div>
                                <div>
                                    <label class="form-label text-[11px]">NPWP</label>
                                    <input type="text" name="official_<?= $rKey ?>_npwp" value="<?= esc($o['npwp'] ?? '') ?>" class="form-input h-8 text-xs" <?= $can('master.write') ? '' : 'disabled' ?>>
                                </div>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
                <?php if ($can('master.write')): ?>
                    <div class="flex justify-end"><button type="submit" class="btn btn-primary btn-sm">Simpan Data Pejabat</button></div>
                <?php endif ?>
            </form>
        </div>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
