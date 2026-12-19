<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold tracking-tight">Impor Excel & Laporan Rekonsiliasi</h1>
        <p class="text-xs text-muted-foreground mt-0.5">Tahap 1: Analisis & pratinjau deteksi galat (<code>#REF!</code>, tanggal kosong/1899, nomor bukti ganda). Tahap 2: Simpan hanya setelah disetujui.</p>
    </div>

    <!-- Hasil Rekonsiliasi Setelah Commit -->
    <?php if (! empty($reconcile)): ?>
        <div class="card border-success/40 p-5 space-y-3">
            <h2 class="text-sm font-semibold text-success">Laporan Rekonsiliasi Impor</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div><span class="text-muted-foreground block">Berhasil Diposting</span><strong class="text-base"><?= (int) $reconcile['imported'] ?> baris</strong></div>
                <div><span class="text-muted-foreground block">Dilewati / Duplikat</span><strong class="text-base"><?= (int) $reconcile['skipped'] ?> baris</strong></div>
                <div><span class="text-muted-foreground block">Saldo Akhir Sistem</span><strong class="text-base tabular-nums"><?= rupiah($reconcile['system_balance']) ?></strong></div>
                <div><span class="text-muted-foreground block">Saldo Akhir Excel</span><strong class="text-base tabular-nums"><?= rupiah($reconcile['excel_balance']) ?></strong></div>
            </div>
            <?php if (! empty($reconcile['errors'])): ?>
                <div class="rounded border border-warning/40 bg-warning/10 p-3 text-xs space-y-1">
                    <p class="font-semibold">Catatan Baris Gagal/Dilewati:</p>
                    <?php foreach (array_slice($reconcile['errors'], 0, 10) as $err): ?>
                        <p>• <?= esc($err) ?></p>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
    <?php endif ?>

    <!-- Form Unggah / Pilih File Contoh DATA/ -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="card p-5 space-y-3">
            <h2 class="text-sm font-semibold">Unggah File Excel (.xlsx / .xls)</h2>
            <form action="<?= site_url('impor/preview') ?>" method="post" enctype="multipart/form-data" class="space-y-3">
                <?= csrf_field() ?>
                <div>
                    <label class="form-label">Pilih File Excel</label>
                    <input type="file" name="excel_file" accept=".xlsx,.xls" required class="form-input py-1.5 text-xs">
                </div>
                <button type="submit" class="btn btn-primary btn-sm"><?= lucide('upload', 15) ?> Analisis & Pratinjau</button>
            </form>
        </div>

        <?php if ($sampleFiles !== []): ?>
            <div class="card p-5 space-y-3">
                <h2 class="text-sm font-semibold">Atau Pratinjau File dari Folder <code>DATA/</code></h2>
                <form action="<?= site_url('impor/preview') ?>" method="post" class="space-y-3">
                    <?= csrf_field() ?>
                    <div>
                        <label class="form-label">Pilih File Excel Lokal</label>
                        <select name="sample_file" class="form-select text-xs">
                            <?php foreach ($sampleFiles as $sf): ?>
                                <option value="<?= esc($sf) ?>"><?= esc($sf) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm">Analisis File Terpilih</button>
                </form>
            </div>
        <?php endif ?>
    </div>

    <!-- Hasil Pratinjau Dry-Run -->
    <?php if ($analysis): ?>
        <div class="space-y-4">
            <div class="card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold">Pratinjau: <?= esc($analysis['file_name']) ?></h2>
                        <p class="text-xs text-muted-foreground">
                            Sheet aktif: <strong><?= esc($analysis['target_sheet']) ?></strong> ·
                            Baris valid: <strong class="text-success"><?= (int) $analysis['summary']['valid'] ?></strong> ·
                            Baris bermasalah: <strong class="text-destructive"><?= (int) $analysis['summary']['invalid'] ?></strong> ·
                            Galat rumus workbook: <strong class="text-warning"><?= count($analysis['formula_errors']) ?></strong>
                        </p>
                    </div>
                    <form action="<?= site_url('impor/sheet') ?>" method="post" class="flex items-center gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="token" value="<?= esc($token) ?>">
                        <select name="sheet_name" onchange="this.form.submit()" class="form-select h-8 text-xs w-56">
                            <?php foreach ($analysis['sheets'] as $sh): ?>
                                <option value="<?= esc($sh['name']) ?>" <?= $sh['name'] === $analysis['target_sheet'] ? 'selected' : '' ?>>
                                    <?= esc($sh['name']) ?> (<?= (int) $sh['rows'] ?> brs<?= $sh['errors'] > 0 ? ', ' . $sh['errors'] . ' #ERR' : '' ?>)
                                </option>
                            <?php endforeach ?>
                        </select>
                    </form>
                </div>

                <?php if ($analysis['formula_errors'] !== []): ?>
                    <?= view_cell('App\Cells\AlertCell', [
                        'type'    => 'warning',
                        'title'   => count($analysis['formula_errors']) . ' sel rusak (#REF!/#VALUE!) terdeteksi di workbook',
                        'message' => 'Contoh: ' . implode(', ', array_map(static fn ($e) => "{$e['sheet']}!{$e['cell']} ({$e['error']})", array_slice($analysis['formula_errors'], 0, 5))),
                    ]) ?>
                <?php endif ?>

                <?php if ($analysis['issues'] !== []): ?>
                    <div class="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-xs space-y-1">
                        <p class="font-semibold text-destructive">Baris Bermasalah (otomatis dilewati, tidak ditebak):</p>
                        <?php foreach (array_slice($analysis['issues'], 0, 12) as $iss): ?>
                            <p>• <?= esc($iss) ?></p>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>

                <?php if ((int) $analysis['summary']['valid'] > 0): ?>
                    <form action="<?= site_url('impor/commit') ?>" method="post" class="flex flex-wrap items-end gap-3 pt-2 border-t border-border">
                        <?= csrf_field() ?>
                        <input type="hidden" name="token" value="<?= esc($token) ?>">
                        <div>
                            <label class="form-label">Rekening Tujuan di Program Aktif</label>
                            <select name="account_type" class="form-select h-9 text-xs w-48">
                                <option value="CASH" <?= $analysis['account_hint'] === 'CASH' ? 'selected' : '' ?>>Kas Tunai (BKT)</option>
                                <option value="BANK" <?= $analysis['account_hint'] === 'BANK' ? 'selected' : '' ?>>Rekening Bank</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm h-9" onclick="return confirm('Impor <?= (int) $analysis['summary']['valid'] ?> baris valid ke program aktif?')">
                            <?= lucide('check', 15) ?> Konfirmasi & Impor <?= (int) $analysis['summary']['valid'] ?> Baris Valid
                        </button>
                    </form>
                <?php endif ?>
            </div>

            <div class="card overflow-hidden">
                <div class="overflow-x-auto max-h-[480px]">
                    <table class="data-table">
                        <thead>
                            <tr><th>Baris</th><th>Tanggal</th><th>No. Bukti</th><th>Uraian</th><th class="text-right">Masuk</th><th class="text-right">Keluar</th><th class="text-right">Saldo Excel</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($analysis['rows'] as $r): ?>
                                <tr class="<?= $r['has_error'] ? 'bg-destructive/5' : '' ?>">
                                    <td class="tabular-nums text-xs"><?= (int) $r['excel_row'] ?></td>
                                    <td class="tabular-nums whitespace-nowrap"><?= esc($r['date'] ?: '-') ?></td>
                                    <td class="font-mono text-xs"><?= esc($r['doc_no'] ?: '-') ?></td>
                                    <td class="max-w-sm truncate"><?= esc($r['description']) ?></td>
                                    <td class="num"><?= bccomp($r['in'], '0', 2) > 0 ? rupiah($r['in'], false) : '-' ?></td>
                                    <td class="num"><?= bccomp($r['out'], '0', 2) > 0 ? rupiah($r['out'], false) : '-' ?></td>
                                    <td class="num"><?= $r['excel_bal'] !== null ? rupiah($r['excel_bal'], false) : '-' ?></td>
                                    <td class="text-xs">
                                        <?php if ($r['has_error']): ?>
                                            <span class="badge badge-destructive" title="<?= esc(implode('; ', $r['errors'])) ?>">Bermasalah</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Valid</span>
                                        <?php endif ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
