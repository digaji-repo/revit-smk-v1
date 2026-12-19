<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold tracking-tight">Bukti Setor Pajak & NTPN</h1>
        <p class="text-xs text-muted-foreground mt-0.5">Pilih baris pajak yang belum disetor (satu jenis pajak per setoran) lalu catat Kode Billing dan NTPN.</p>
    </div>

    <!-- Pajak Belum Disetor -->
    <form action="<?= site_url('pajak/setor') ?>" method="post" class="card overflow-hidden" x-data="bulkTable(<?= esc(json_encode(array_column($unpaid, 'id')), 'attr') ?>)">
        <?= csrf_field() ?>
        <div class="px-4 py-3 border-b border-border flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-semibold">Pajak Belum Disetor (<?= count($unpaid) ?> baris)</h2>
            <span class="text-xs text-muted-foreground" x-text="selected.length + ' baris dipilih'"></span>
        </div>

        <?php if ($can('tax.deposit') && $unpaid !== []): ?>
            <div class="p-4 bg-muted/30 border-b border-border grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div><label class="form-label">Masa Pajak (YYYY-MM)</label><input type="month" name="masa_pajak" value="<?= date('Y-m') ?>" class="form-input h-9 text-xs"></div>
                <div><label class="form-label">Tanggal Setor</label><input type="date" name="deposit_date" value="<?= date('Y-m-d') ?>" class="form-input h-9 text-xs"></div>
                <div><label class="form-label">Kode Billing</label><input type="text" name="billing_code" placeholder="ID Billing e-Billing" class="form-input h-9 text-xs tabular-nums"></div>
                <div><label class="form-label">NTPN</label><input type="text" name="ntpn" placeholder="Nomor Transaksi Penerimaan Negara" class="form-input h-9 text-xs font-mono"></div>
                <button type="submit" :disabled="selected.length === 0" class="btn btn-primary btn-sm h-9">Catat Bukti Setor</button>
            </div>
        <?php endif ?>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-8"><input type="checkbox" :checked="allSelected" @change="toggleAll()"></th>
                        <th>Jenis</th>
                        <th>No. Bukti</th>
                        <th>Tanggal Nota</th>
                        <th>Toko / Pemilik / NIK</th>
                        <th class="text-right">DPP</th>
                        <th class="text-right">Jumlah Setor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($unpaid as $u): ?>
                        <tr>
                            <td><input type="checkbox" name="tax_ids[]" value="<?= (int) $u['id'] ?>" :checked="selected.includes('<?= (int) $u['id'] ?>')" @change="toggle('<?= (int) $u['id'] ?>')"></td>
                            <td><span class="badge badge-primary"><?= esc($u['tax_code']) ?></span></td>
                            <td class="font-medium tabular-nums"><?= esc($u['doc_no']) ?></td>
                            <td class="tabular-nums whitespace-nowrap"><?= esc(tgl_indo($u['txn_date'])) ?></td>
                            <td class="text-xs">
                                <div class="font-medium"><?= esc($u['payee_name'] ?: '-') ?></div>
                                <div class="text-muted-foreground"><?= esc(($u['owner_name'] ? $u['owner_name'] . ' · ' : '') . ($u['nik'] ?: '')) ?></div>
                            </td>
                            <td class="num"><?= rupiah($u['base_amount'], false) ?></td>
                            <td class="num font-semibold"><?= rupiah($u['tax_amount'], false) ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($unpaid === []): ?>
                        <tr><td colspan="7" class="py-8 text-center text-muted-foreground">Seluruh pajak sudah disetor.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </form>

    <!-- Riwayat Bukti Setor -->
    <div class="card overflow-hidden">
        <div class="px-4 py-3 border-b border-border font-semibold text-sm">Riwayat Bukti Setor Pajak (<?= count($deposits) ?>)</div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Jenis Pajak</th><th>Masa</th><th>Tgl Setor</th><th>Kode Billing</th><th>NTPN</th><th class="text-right">Jumlah</th><th>Status</th><?php if ($can('tax.deposit')): ?><th class="w-32">Aksi</th><?php endif ?></tr>
                </thead>
                <tbody>
                    <?php foreach ($deposits as $d): ?>
                        <tr>
                            <td><span class="badge badge-primary"><?= esc($d['tax_code']) ?></span> <span class="text-xs text-muted-foreground">(<?= (int) $d['item_count'] ?> bukti)</span></td>
                            <td class="tabular-nums"><?= esc($d['masa_pajak']) ?></td>
                            <td class="tabular-nums"><?= esc(tgl_indo($d['deposit_date'])) ?></td>
                            <td class="font-mono text-xs"><?= esc($d['billing_code'] ?: '-') ?></td>
                            <td class="font-mono text-xs font-semibold"><?= esc($d['ntpn'] ?: '-') ?></td>
                            <td class="num font-semibold"><?= rupiah($d['amount'], false) ?></td>
                            <td><?= view_cell('App\Cells\BadgeCell', ['status' => $d['status']]) ?></td>
                            <?php if ($can('tax.deposit')): ?>
                                <td>
                                    <?php if ($d['status'] !== 'deposited'): ?>
                                        <form action="<?= site_url('pajak/setor/' . (int) $d['id'] . '/ntpn') ?>" method="post" class="flex items-center gap-1">
                                            <?= csrf_field() ?>
                                            <input type="text" name="ntpn" required placeholder="NTPN" class="form-input h-7 text-xs w-28">
                                            <button type="submit" class="btn btn-primary btn-sm h-7 px-2 text-xs">Simpan</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-xs text-success">Lengkap</span>
                                    <?php endif ?>
                                </td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($deposits === []): ?>
                        <tr><td colspan="8" class="py-8 text-center text-muted-foreground">Belum ada riwayat bukti setor pajak.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
