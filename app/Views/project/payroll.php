<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Upah & Absensi Tukang Mingguan</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Kelola pekerja (Mandor/Tukang/Pekerja), HOK mingguan, dan posting pembayaran upah langsung ke BKT.</p>
        </div>
        <?php if ($can('project.write')): ?>
            <div class="flex items-center gap-2">
                <div x-data="modalSheet(false)">
                    <button type="button" @click="show()" class="btn btn-secondary btn-sm"><?= lucide('plus', 14) ?> Tambah Pekerja</button>
                    <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                        <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                            <h3 class="text-sm font-semibold mb-3">Tambah Pekerja / Tukang</h3>
                            <form action="<?= site_url('upah/pekerja') ?>" method="post" class="space-y-3">
                                <?= csrf_field() ?>
                                <div><label class="form-label">Nama Lengkap *</label><input type="text" name="name" required class="form-input"></div>
                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <label class="form-label">Peran *</label>
                                        <select name="role_code" class="form-select">
                                            <option value="M">M - Mandor</option>
                                            <option value="T" selected>T - Tukang</option>
                                            <option value="P">P - Pekerja</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label">L/P</label>
                                        <select name="gender" class="form-select"><option value="L">L</option><option value="P">P</option></select>
                                    </div>
                                    <div>
                                        <label class="form-label">Domisili</label>
                                        <select name="residence" class="form-select"><option value="dalam_desa">Dalam Desa</option><option value="luar_desa">Luar Desa</option></select>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <?= view_cell('App\Cells\MoneyInputCell', ['name' => 'daily_rate', 'label' => 'Upah / HOK *', 'value' => '160000', 'required' => true]) ?>
                                    <div><label class="form-label">NIK</label><input type="text" name="nik" class="form-input"></div>
                                </div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div x-data="modalSheet(false)">
                    <button type="button" @click="show()" class="btn btn-primary btn-sm"><?= lucide('plus', 14) ?> Buat Minggu Kerja</button>
                    <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                        <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                            <h3 class="text-sm font-semibold mb-3">Buat Minggu Kerja Baru</h3>
                            <form action="<?= site_url('upah/minggu') ?>" method="post" class="space-y-3">
                                <?= csrf_field() ?>
                                <div><label class="form-label">Minggu Ke- *</label><input type="number" name="week_no" required min="1" value="<?= count($weeks) + 1 ?>" class="form-input"></div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div><label class="form-label">Tanggal Mulai *</label><input type="date" name="start_date" required value="<?= date('Y-m-d') ?>" class="form-input"></div>
                                    <div><label class="form-label">Tanggal Selesai *</label><input type="date" name="end_date" required value="<?= date('Y-m-d', strtotime('+6 days')) ?>" class="form-input"></div>
                                </div>
                                <div><label class="form-label">Paket Pekerjaan</label><input type="text" name="work_package" class="form-input" placeholder="Pekerjaan Paving & Rehabilitasi Ruang"></div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif ?>
    </div>

    <?php if ($selectedWeek): ?>
        <?php
        $lineByWorker = [];
        foreach ($payrollLines as $pl) {
            $lineByWorker[(int) $pl['worker_id']] = $pl;
        }
        ?>
        <div class="card overflow-hidden">
            <div class="px-4 py-3 border-b border-border flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <form method="get">
                        <select name="week_id" onchange="this.form.submit()" class="form-select h-8 text-xs w-64">
                            <?php foreach ($weeks as $w): ?>
                                <option value="<?= (int) $w['id'] ?>" <?= (int) $w['id'] === (int) $selectedWeek['id'] ? 'selected' : '' ?>>
                                    Minggu <?= (int) $w['week_no'] ?> (<?= tgl_indo($w['start_date']) ?> - <?= tgl_indo($w['end_date']) ?>)
                                </option>
                            <?php endforeach ?>
                        </select>
                    </form>
                </div>
                <?php if ($can('finance.write') && $payrollLines !== []): ?>
                    <form action="<?= site_url('upah/post-bkt') ?>" method="post" class="flex items-center gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="work_week_id" value="<?= (int) $selectedWeek['id'] ?>">
                        <input type="date" name="txn_date" required value="<?= esc($selectedWeek['end_date']) ?>" class="form-input h-8 text-xs w-36">
                        <button type="submit" class="btn btn-primary btn-sm h-8">Posting Upah Minggu ke BKT</button>
                    </form>
                <?php endif ?>
            </div>

            <form action="<?= site_url('upah/simpan-hok') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="work_week_id" value="<?= (int) $selectedWeek['id'] ?>">
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr><th>Nama Pekerja</th><th>Peran</th><th class="text-right">Upah / HOK</th><th class="w-28 text-right">Jumlah HOK</th><th class="text-right">Total Upah (Rp)</th><th>Status BKT</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($workers as $wk):
                                $pl = $lineByWorker[(int) $wk['id']] ?? null;
                            ?>
                                <tr>
                                    <td class="font-medium"><?= esc($wk['name']) ?></td>
                                    <td><span class="badge badge-neutral"><?= esc($wk['role_code']) ?></span></td>
                                    <td class="num"><?= rupiah($wk['daily_rate'], false) ?></td>
                                    <td>
                                        <input type="text" name="hok[<?= (int) $wk['id'] ?>]" value="<?= esc($pl ? (string) $pl['total_hok'] : '0') ?>"
                                               <?= ($pl && ! empty($pl['transaction_id'])) || ! $can('project.write') ? 'disabled' : '' ?>
                                               class="form-input h-8 text-xs text-right tabular-nums">
                                    </td>
                                    <td class="num font-semibold"><?= $pl ? rupiah($pl['gross'], false) : '-' ?></td>
                                    <td>
                                        <?php if ($pl && ! empty($pl['doc_no'])): ?>
                                            <span class="badge badge-success">Posted · <?= esc($pl['doc_no']) ?></span>
                                        <?php elseif ($pl): ?>
                                            <span class="badge badge-warning">Belum Diposting</span>
                                        <?php else: ?>
                                            <span class="text-xs text-muted-foreground">-</span>
                                        <?php endif ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                            <?php if ($workers === []): ?>
                                <tr><td colspan="6" class="py-8 text-center text-muted-foreground">Tambahkan pekerja/tukang terlebih dahulu.</td></tr>
                            <?php endif ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($workers !== [] && $can('project.write')): ?>
                    <div class="p-3 border-t border-border flex justify-end">
                        <button type="submit" class="btn btn-secondary btn-sm">Simpan Rekap HOK</button>
                    </div>
                <?php endif ?>
            </form>
        </div>
    <?php else: ?>
        <?= view_cell('App\Cells\EmptyStateCell', ['title' => 'Belum ada minggu kerja', 'description' => 'Tambahkan pekerja dan buat Minggu Kerja untuk mencatat absensi HOK serta memposting upah mingguan ke BKT.']) ?>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
