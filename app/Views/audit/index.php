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
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Entitas & ID</th>
                        <th>Aksi</th>
                        <th>IP</th>
                        <th class="w-32">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l):
                        $lid          = (int) $l['id'];
                        $beforePretty = $l['before'] ? json_encode(json_decode((string) $l['before'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '-';
                        $afterPretty  = $l['after'] ? json_encode(json_decode((string) $l['after'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '-';
                    ?>
                        <tr>
                            <td class="text-xs tabular-nums whitespace-nowrap"><?= esc($l['created_at']) ?></td>
                            <td class="text-xs"><?= esc($l['user_name'] ?: 'Sistem') ?></td>
                            <td class="text-xs font-mono"><?= esc($l['entity']) ?>#<?= esc((string) ($l['entity_id'] ?? '-')) ?></td>
                            <td><span class="badge badge-neutral"><?= esc($l['action']) ?></span></td>
                            <td class="text-xs text-muted-foreground tabular-nums"><?= esc($l['ip'] ?: '-') ?></td>
                            <td>
                                <button type="button"
                                        @click="$store.detailDrawer.openTemplate('Detail Audit Log', '<?= esc($l['entity'] . '#' . ($l['entity_id'] ?? '-') . ' · ' . $l['action'], 'js') ?>', 'audit-tpl-<?= $lid ?>')"
                                        class="btn btn-outline btn-sm h-7 text-xs"><?= lucide('eye', 13) ?> Detail</button>
                                <template id="audit-tpl-<?= $lid ?>">
                                    <div class="space-y-4 text-xs">
                                        <div class="rounded-md border border-border p-3 bg-muted/20 grid grid-cols-2 gap-2">
                                            <div><span class="text-muted-foreground block">Waktu</span><strong><?= esc($l['created_at']) ?></strong></div>
                                            <div><span class="text-muted-foreground block">Pengguna</span><strong><?= esc($l['user_name'] ?: 'Sistem') ?></strong></div>
                                            <div><span class="text-muted-foreground block">Entitas</span><strong class="font-mono"><?= esc($l['entity']) ?>#<?= esc((string) ($l['entity_id'] ?? '-')) ?></strong></div>
                                            <div><span class="text-muted-foreground block">Aksi / IP</span><strong><?= esc($l['action']) ?> · <?= esc($l['ip'] ?: '-') ?></strong></div>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-destructive mb-1">Before (Sebelum Perubahan)</p>
                                            <pre class="rounded-md border border-border bg-muted/30 p-3 overflow-x-auto text-[11px] font-mono"><?= esc((string) $beforePretty) ?></pre>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-success mb-1">After (Sesudah Perubahan)</p>
                                            <pre class="rounded-md border border-border bg-muted/30 p-3 overflow-x-auto text-[11px] font-mono"><?= esc((string) $afterPretty) ?></pre>
                                        </div>
                                    </div>
                                </template>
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
