<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Honor Panitia P2SP</h1>
            <p class="text-xs text-muted-foreground mt-0.5">PPh 21 dihitung otomatis per golongan (PNS IV 15%, PNS III 5%, Non-PNS 5% × 50%). Pembayaran langsung diposting ke BKT.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="get">
                <select name="period_id" onchange="this.form.submit()" class="form-select h-9 text-xs w-44">
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (int) $periodId === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= nama_bulan((int) $p['month']) ?> <?= (int) $p['year'] ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </form>
            <?php if ($periodId && $honorariums !== []): ?>
                <button type="button"
                        @click="$store.previewModal.openIframe('Pratinjau Tanda Terima Honor Panitia', '<?= site_url('honor/cetak?period_id=' . (int) $periodId) ?>')"
                        class="btn btn-outline btn-sm h-9"><?= lucide('eye', 15) ?> Pratinjau Cetak</button>
            <?php endif ?>
        </div>
    </div>

    <!-- Daftar Honor Periode -->
    <div class="card overflow-hidden">
        <div class="px-4 py-3 border-b border-border flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-semibold">Daftar Tanda Terima Honor Periode Terpilih</h2>
            <?php if ($periodId && $can('project.write')): ?>
                <div class="flex flex-wrap items-center gap-2">
                    <form action="<?= site_url('honor/generate') ?>" method="post" class="flex items-center gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">
                        <input type="number" name="months_multiplier" value="1" min="1" max="12" class="form-input h-8 text-xs w-16 text-center" title="Jumlah bulan">
                        <button type="submit" class="btn btn-secondary btn-sm h-8">Hitung Honor Otomatis</button>
                    </form>
                    <?php
                    $hasDraft = array_filter($honorariums, static fn ($h) => $h['status'] === 'draft') !== [];
                    if ($hasDraft && $can('finance.write')):
                    ?>
                        <form action="<?= site_url('honor/post-bkt') ?>" method="post" class="flex items-center gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="period_id" value="<?= (int) $periodId ?>">
                            <input type="date" name="txn_date" required value="<?= date('Y-m-d') ?>" class="form-input h-8 text-xs w-36">
                            <button type="submit" class="btn btn-primary btn-sm h-8">Posting ke BKT</button>
                        </form>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr><th>No</th><th>Nama & NIP</th><th>Jabatan</th><th>Golongan</th><th class="text-right">Bruto (Rp)</th><th class="text-right">PPh 21 (Rp)</th><th class="text-right">Diterima (Rp)</th><th>Status / Bukti</th></tr>
                </thead>
                <tbody>
                    <?php
                    $tGross = '0.00'; $tTax = '0.00'; $tNet = '0.00';
                    foreach ($honorariums as $i => $h):
                        $tGross = bcadd($tGross, (string) $h['gross'], 2);
                        $tTax   = bcadd($tTax, (string) $h['tax_amount'], 2);
                        $tNet   = bcadd($tNet, (string) $h['net'], 2);
                    ?>
                        <tr>
                            <td class="tabular-nums"><?= $i + 1 ?></td>
                            <td>
                                <div class="font-medium"><?= esc($h['name']) ?></div>
                                <div class="text-[11px] text-muted-foreground tabular-nums"><?= esc($h['nip'] ? 'NIP. ' . $h['nip'] : 'Non PNS') ?></div>
                            </td>
                            <td><?= esc($h['position']) ?></td>
                            <td class="text-xs"><?= esc($h['rank_gol'] ?: $h['tax_group']) ?></td>
                            <td class="num"><?= rupiah($h['gross'], false) ?></td>
                            <td class="num text-destructive"><?= rupiah($h['tax_amount'], false) ?></td>
                            <td class="num font-semibold"><?= rupiah($h['net'], false) ?></td>
                            <td>
                                <?= view_cell('App\Cells\BadgeCell', ['status' => $h['status']]) ?>
                                <?php if (! empty($h['doc_no'])): ?>
                                    <span class="text-xs font-mono ml-1"><?= esc($h['doc_no']) ?></span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($honorariums === []): ?>
                        <tr><td colspan="8" class="py-8 text-center text-muted-foreground">Klik "Hitung Honor Otomatis" untuk membuat daftar honor bulan ini dari anggota panitia.</td></tr>
                    <?php endif ?>
                </tbody>
                <?php if ($honorariums !== []): ?>
                    <tfoot>
                        <tr>
                            <td colspan="4">JUMLAH</td>
                            <td class="num"><?= rupiah($tGross, false) ?></td>
                            <td class="num"><?= rupiah($tTax, false) ?></td>
                            <td class="num"><?= rupiah($tNet, false) ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                <?php endif ?>
            </table>
        </div>
    </div>

    <!-- Master Anggota Panitia -->
    <div class="card overflow-hidden">
        <div class="px-4 py-3 border-b border-border flex items-center justify-between">
            <h2 class="text-sm font-semibold">Susunan Anggota Panitia P2SP (<?= count($members) ?>)</h2>
            <?php if ($can('project.write')): ?>
                <div x-data="modalSheet(false)">
                    <button type="button" @click="show()" class="btn btn-outline btn-sm h-8"><?= lucide('plus', 14) ?> Tambah Anggota</button>
                    <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                        <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                            <h3 class="text-sm font-semibold mb-3">Tambah Anggota Panitia</h3>
                            <form action="<?= site_url('honor/anggota') ?>" method="post" class="space-y-3">
                                <?= csrf_field() ?>
                                <div><label class="form-label">Nama Lengkap *</label><input type="text" name="name" required class="form-input"></div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div><label class="form-label">Jabatan *</label><input type="text" name="position" required class="form-input"></div>
                                    <div><label class="form-label">NIP</label><input type="text" name="nip" class="form-input"></div>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div><label class="form-label">Pangkat/Gol</label><input type="text" name="rank_gol" class="form-input"></div>
                                    <div>
                                        <label class="form-label">Kelompok PPh 21 *</label>
                                        <select name="tax_group" class="form-select">
                                            <option value="PNS_IV">PNS Gol IV (15%)</option>
                                            <option value="PNS_III">PNS Gol III (5%)</option>
                                            <option value="NON_PNS">Non-PNS (5% x 50%)</option>
                                        </select>
                                    </div>
                                </div>
                                <?= view_cell('App\Cells\MoneyInputCell', ['name' => 'monthly_honor', 'label' => 'Honor per Bulan *', 'required' => true]) ?>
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
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Nama</th><th>Jabatan</th><th>Pangkat/Gol</th><th>Kelompok Pajak</th><th class="text-right">Honor / Bulan</th></tr></thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td class="font-medium"><?= esc($m['name']) ?></td>
                            <td><?= esc($m['position']) ?></td>
                            <td class="text-xs"><?= esc($m['rank_gol'] ?: '-') ?></td>
                            <td><span class="badge badge-neutral"><?= esc($m['tax_group'] ?: '-') ?></span></td>
                            <td class="num font-medium"><?= rupiah($m['monthly_honor'], false) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
