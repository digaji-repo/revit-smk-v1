<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Periode & Penguncian Bulan</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Periode yang dikunci menolak semua transaksi baru/perubahan di level aplikasi dan database (BR-08).</p>
        </div>
        <?php if ($can('period.manage')): ?>
            <div x-data="modalSheet(false)">
                <button type="button" @click="show()" class="btn btn-primary btn-sm h-9"><?= lucide('plus', 14) ?> Buka Periode Baru</button>
                <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/60">
                    <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-sm rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-semibold">Buka Periode Bulan Baru</h3>
                            <button type="button" @click="close()" class="btn btn-ghost btn-icon h-7 w-7"><?= lucide('x', 15) ?></button>
                        </div>
                        <form action="<?= site_url('periode') ?>" method="post" class="space-y-3">
                            <?= csrf_field() ?>
                            <div>
                                <label class="form-label">Bulan *</label>
                                <select name="month" class="form-select">
                                    <?php for ($m = 1; $m <= 12; $m++): ?>
                                        <option value="<?= $m ?>" <?= $m === (int) date('n') ? 'selected' : '' ?>><?= nama_bulan($m) ?></option>
                                    <?php endfor ?>
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Tahun *</label>
                                <input type="number" name="year" value="<?= esc((string) ($activeProgram['fiscal_year'] ?? date('Y'))) ?>" required class="form-input tabular-nums">
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm">Buka Periode</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif ?>
    </div>

    <div class="card overflow-hidden">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th class="text-right">Posted</th>
                        <th class="text-right">Draft</th>
                        <th>Status</th>
                        <th>Info Penutupan / Pembukaan Ulang</th>
                        <th class="w-40">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($periods as $p): ?>
                        <tr>
                            <td class="font-semibold"><?= nama_bulan((int) $p['month']) ?> <?= (int) $p['year'] ?></td>
                            <td class="num"><?= (int) $p['posted_count'] ?></td>
                            <td class="num"><?= (int) $p['draft_count'] ?></td>
                            <td><?= view_cell('App\Cells\BadgeCell', ['status' => $p['status']]) ?></td>
                            <td class="text-xs text-muted-foreground">
                                <?php if ($p['status'] === 'closed'): ?>
                                    Dikunci oleh <?= esc($p['closed_by_name'] ?: '-') ?> pada <?= esc($p['closed_at'] ?: '-') ?>
                                <?php elseif (! empty($p['reopen_reason'])): ?>
                                    Dibuka ulang: "<?= esc($p['reopen_reason']) ?>"
                                <?php else: ?>
                                    Siap menerima transaksi
                                <?php endif ?>
                            </td>
                            <td>
                                <?php if ($p['status'] === 'open' && $can('period.close')): ?>
                                    <form action="<?= site_url('periode/' . (int) $p['id'] . '/close') ?>" method="post"
                                          onsubmit="return confirm('Kunci periode <?= nama_bulan((int) $p['month']) ?> <?= (int) $p['year'] ?>? Setelah dikunci, tidak ada transaksi yang dapat diubah.')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm h-7 text-xs">
                                            <?= lucide('lock', 13) ?> Kunci Bulan
                                        </button>
                                    </form>
                                <?php elseif ($p['status'] === 'closed' && $can('period.reopen')): ?>
                                    <div x-data="modalSheet(false)">
                                        <button type="button" @click="show()" class="btn btn-destructive btn-sm h-7 text-xs">
                                            <?= lucide('unlock', 13) ?> Buka Kembali
                                        </button>
                                        <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                                            <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                                                <h3 class="text-sm font-semibold mb-2">Buka Kembali Periode (Admin)</h3>
                                                <p class="text-xs text-muted-foreground mb-3">Tindakan ini akan tercatat di Jejak Audit secara permanen.</p>
                                                <form action="<?= site_url('periode/' . (int) $p['id'] . '/reopen') ?>" method="post" class="space-y-3">
                                                    <?= csrf_field() ?>
                                                    <div>
                                                        <label class="form-label">Alasan Pembukaan *</label>
                                                        <textarea name="reopen_reason" required minlength="5" class="form-textarea" placeholder="Jelaskan alasan membuka kembali periode ini..."></textarea>
                                                    </div>
                                                    <div class="flex justify-end gap-2">
                                                        <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                                                        <button type="submit" class="btn btn-destructive btn-sm">Buka Periode</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="text-xs text-muted-foreground">-</span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
