<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Jejak Audit (Audit Log)</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Rekam jejak seluruh perubahan data keuangan, pajak, periode, dan master (tidak dapat diubah pengguna).</p>
        </div>
        <form method="get" class="flex items-center gap-2">
            <select name="entity" class="form-select h-8 text-xs w-44">
                <option value="">Semua Entitas</option>
                <?php foreach ($entities as $en): ?>
                    <option value="<?= esc($en) ?>" <?= $entity === $en ? 'selected' : '' ?>><?= esc($en) ?></option>
                <?php endforeach ?>
            </select>
            <input type="text" name="action" value="<?= esc($action) ?>" placeholder="Aksi (create/update/post)..." class="form-input h-8 text-xs w-44">
            <button type="submit" class="btn btn-secondary btn-sm h-8">Filter</button>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Entitas & ID</th>
                        <th>Aksi</th>
                        <th>IP</th>
                        <th>Detail Perubahan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td class="text-xs tabular-nums whitespace-nowrap"><?= esc($l['created_at']) ?></td>
                            <td class="text-xs"><?= esc($l['user_name'] ?: 'Sistem') ?></td>
                            <td class="text-xs font-mono"><?= esc($l['entity']) ?>#<?= esc((string) ($l['entity_id'] ?? '-')) ?></td>
                            <td><span class="badge badge-neutral"><?= esc($l['action']) ?></span></td>
                            <td class="text-xs text-muted-foreground tabular-nums"><?= esc($l['ip'] ?: '-') ?></td>
                            <td class="text-xs max-w-md">
                                <details>
                                    <summary class="cursor-pointer text-primary hover:underline">Lihat JSON</summary>
                                    <div class="mt-1.5 space-y-1">
                                        <?php if ($l['before']): ?>
                                            <div class="text-[11px]"><span class="font-semibold text-destructive">Before:</span> <code class="break-all"><?= esc((string) $l['before']) ?></code></div>
                                        <?php endif ?>
                                        <?php if ($l['after']): ?>
                                            <div class="text-[11px]"><span class="font-semibold text-success">After:</span> <code class="break-all"><?= esc((string) $l['after']) ?></code></div>
                                        <?php endif ?>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($logs === []): ?>
                        <tr><td colspan="6" class="py-8 text-center text-muted-foreground">Belum ada catatan audit.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
