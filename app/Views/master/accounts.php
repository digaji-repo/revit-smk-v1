<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold tracking-tight">Rekening & Tahap Pencairan Dana</h1>
        <p class="text-xs text-muted-foreground mt-0.5">Kelola informasi rekening Bank & Kas Tunai serta pantau pencairan Tahap 1 (70%) dan Tahap 2 (30%).</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <?php foreach ($accounts as $acc): ?>
            <div class="card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="badge <?= $acc['type'] === 'BANK' ? 'badge-primary' : 'badge-success' ?>"><?= esc($acc['type']) ?></span>
                    <span class="text-xs text-muted-foreground">Saldo Awal: <strong class="tabular-nums text-foreground"><?= rupiah($acc['opening_balance']) ?></strong></span>
                </div>
                <form action="<?= site_url('master/rekening/' . (int) $acc['id']) ?>" method="post" class="space-y-3">
                    <?= csrf_field() ?>
                    <div>
                        <label class="form-label">Nama Rekening</label>
                        <input type="text" name="name" value="<?= esc($acc['name']) ?>" required class="form-input" <?= $can('master.write') ? '' : 'disabled' ?>>
                    </div>
                    <?php if ($acc['type'] === 'BANK'): ?>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="form-label">Nama Bank</label><input type="text" name="bank_name" value="<?= esc($acc['bank_name'] ?? '') ?>" class="form-input" placeholder="Bank Jateng / BRI" <?= $can('master.write') ? '' : 'disabled' ?>></div>
                            <div><label class="form-label">Nomor Rekening</label><input type="text" name="account_no" value="<?= esc($acc['account_no'] ?? '') ?>" class="form-input tabular-nums" <?= $can('master.write') ? '' : 'disabled' ?>></div>
                        </div>
                    <?php endif ?>
                    <?php if ($can('master.write')): ?>
                        <div class="flex justify-end"><button type="submit" class="btn btn-secondary btn-sm">Simpan Perubahan</button></div>
                    <?php endif ?>
                </form>
            </div>
        <?php endforeach ?>
    </div>

    <div class="card overflow-hidden">
        <div class="px-4 py-3 border-b border-border flex items-center justify-between">
            <h2 class="text-sm font-semibold">Tahap Pencairan Dana (Direktorat PSMP)</h2>
            <a href="<?= site_url('buku-bank') ?>" class="btn btn-primary btn-sm h-8">Catat Dana Masuk di Buku Bank</a>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tahap</th>
                        <th class="text-right">Bobot</th>
                        <th class="text-right">Rencana Cair</th>
                        <th class="text-right">Sudah Diterima</th>
                        <th>Tanggal Terima</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tranches as $tr): ?>
                        <tr>
                            <td class="font-medium">Tahap <?= (int) $tr['tranche_no'] ?></td>
                            <td class="num"><?= esc((string) $tr['percentage']) ?>%</td>
                            <td class="num"><?= rupiah($tr['planned_amount']) ?></td>
                            <td class="num font-medium"><?= rupiah($tr['received_amount']) ?></td>
                            <td class="tabular-nums"><?= esc(tgl_indo($tr['received_date'])) ?></td>
                            <td><?= view_cell('App\Cells\BadgeCell', ['status' => $tr['status']]) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
