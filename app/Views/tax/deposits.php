<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold tracking-tight">Bukti Setor Pajak & NTPN</h1>
        <p class="text-xs text-muted-foreground mt-0.5">Pilih baris pajak yang belum disetor (satu jenis pajak per setoran) lalu catat Kode Billing dan NTPN.</p>
    </div>

    <!-- Pajak Belum Disetor (dengan Modal Catat Bukti Setor & NTPN) -->
    <form action="<?= site_url('pajak/setor') ?>" method="post" class="card overflow-hidden" x-data="{ ...bulkTable(<?= esc(json_encode(array_column($unpaid, 'id')), 'attr') ?>), depositModal: false }">
        <?= csrf_field() ?>
        <div class="px-4 py-3 border-b border-border flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold">Pajak Belum Disetor (<?= count($unpaid) ?> baris)</h2>
                <p class="text-[11px] text-muted-foreground" x-text="selected.length + ' baris dipilih (pilih satu jenis pajak yang sama per setoran)'"></p>
            </div>
            <?php if ($can('tax.deposit') && $unpaid !== []): ?>
                <button type="button" @click="depositModal = true" :disabled="selected.length === 0" class="btn btn-primary btn-sm h-8">
                    <?= lucide('shield-check', 14) ?> Catat Bukti Setor (<span x-text="selected.length"></span>)
                </button>
            <?php endif ?>
        </div>

        <!-- Modal Catat Bukti Setor & NTPN -->
        <div x-show="depositModal" x-cloak @keydown.escape.window="depositModal = false" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/60">
            <div @click.outside="depositModal = false" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold">Catat Bukti Setor Pajak & NTPN</h3>
                    <button type="button" @click="depositModal = false" class="btn btn-ghost btn-icon h-7 w-7"><?= lucide('x', 15) ?></button>
                </div>
                <p class="text-xs text-muted-foreground">Akan menyetor <strong x-text="selected.length"></strong> baris pajak terpilih.</p>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="form-label">Masa Pajak *</label><input type="month" name="masa_pajak" value="<?= date('Y-m') ?>" required class="form-input h-9 text-xs"></div>
                    <div><label class="form-label">Tanggal Setor *</label><input type="date" name="deposit_date" value="<?= date('Y-m-d') ?>" required class="form-input h-9 text-xs"></div>
                </div>
                <div><label class="form-label">Kode Billing</label><input type="text" name="billing_code" placeholder="ID Billing e-Billing" class="form-input h-9 text-xs tabular-nums"></div>
                <div><label class="form-label">NTPN</label><input type="text" name="ntpn" placeholder="Nomor Transaksi Penerimaan Negara" class="form-input h-9 text-xs font-mono"></div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="depositModal = false" class="btn btn-secondary btn-sm">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Bukti Setor</button>
                </div>
            </div>
        </div>

        <div class="table-scroll">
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
        <div class="table-scroll">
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
