<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Buku Pembantu Pajak</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Rekap DPP, PPN, PPh 22, PPh 21, PPh 4(2), PPh 23, dan Terima Toko otomatis dari transaksi posted.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?= view('partials/info_guide', ['guideKey' => 'pajak']) ?>
            <form method="get">
                <select name="period_id" onchange="this.form.submit()" class="form-select h-9 text-xs w-44">
                    <option value="">Semua Periode</option>
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (int) $periodId === (int) $p['id'] ? 'selected' : '' ?>>
                            <?= nama_bulan((int) $p['month']) ?> <?= (int) $p['year'] ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </form>
            <?php $qs = $periodId ? '?period_id=' . (int) $periodId : ''; ?>
            <button type="button"
                    @click="$store.previewModal.openIframe('Pratinjau Buku Pembantu Pajak', '<?= site_url('pajak/print' . $qs) ?>')"
                    class="btn btn-outline btn-sm h-9"><?= lucide('eye', 14) ?> <span class="hidden sm:inline">Pratinjau</span></button>
            <a href="<?= site_url('pajak/pdf' . $qs) ?>" target="_blank" class="btn btn-outline btn-sm h-9"><?= lucide('file-text', 14) ?> PDF</a>
            <a href="<?= site_url('pajak/excel' . $qs) ?>" class="btn btn-secondary btn-sm h-9"><?= lucide('download', 14) ?> Excel</a>
            <a href="<?= site_url('pajak/setor') ?>" class="btn btn-primary btn-sm h-9"><?= lucide('shield-check', 15) ?> Bukti Setor & NTPN</a>
        </div>
    </div>

    <!-- Summary Cards per Jenis Pajak -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <?php foreach ($summary as $s): ?>
            <?= view_cell('App\Cells\StatCardCell', [
                'label' => $s['tax_code'] . ' — ' . $s['tax_name'],
                'value' => rupiah($s['total_tax']),
                'sub'   => 'Belum setor: ' . rupiah($s['not_deposited']),
                'icon'  => 'percent',
                'tone'  => bccomp((string) $s['not_deposited'], '0', 2) > 0 ? 'warning' : 'success',
            ]) ?>
        <?php endforeach ?>
    </div>

    <div class="card overflow-hidden">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-10">No</th>
                        <th class="w-24">No. Bukti</th>
                        <th class="w-24">Tanggal</th>
                        <th>Uraian / Penerima</th>
                        <th class="text-right">Nilai Kuitansi</th>
                        <th class="text-right">DPP</th>
                        <th class="text-right">PPN</th>
                        <th class="text-right">PPh 22</th>
                        <th class="text-right">PPh 4(2)</th>
                        <th class="text-right">PPh 23</th>
                        <th class="text-right">PPh 21</th>
                        <th class="text-right">Terima Toko</th>
                        <th>Setor</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): $tid = (int) $r['transaction_id']; ?>
                        <tr>
                            <td class="text-muted-foreground tabular-nums"><?= $i + 1 ?></td>
                            <td class="font-medium tabular-nums whitespace-nowrap">
                                <button type="button"
                                        @click="$store.detailDrawer.openUrl('<?= site_url('transaksi/' . $tid . '/drawer') ?>', 'Detail <?= esc($r['doc_no'], 'js') ?>', '<?= esc(tgl_indo($r['txn_date'], true), 'js') ?>')"
                                        class="underline decoration-dotted hover:decoration-solid">
                                    <?= esc($r['doc_no']) ?>
                                </button>
                            </td>
                            <td class="tabular-nums whitespace-nowrap"><?= esc(tgl_indo($r['txn_date'])) ?></td>
                            <td class="max-w-xs">
                                <div class="truncate" title="<?= esc($r['description']) ?>"><?= esc($r['description']) ?></div>
                                <div class="text-[11px] text-muted-foreground"><?= esc($r['payee_name'] ?: '-') ?> <?= $r['has_override'] ? '· <span class="text-warning font-medium">Override</span>' : '' ?></div>
                            </td>
                            <td class="num"><?= rupiah($r['gross_amount'], false) ?></td>
                            <td class="num"><?= rupiah($r['dpp'], false) ?></td>
                            <td class="num"><?= bccomp($r['PPN'], '0', 2) > 0 ? rupiah($r['PPN'], false) : '-' ?></td>
                            <td class="num"><?= bccomp($r['PPH22'], '0', 2) > 0 ? rupiah($r['PPH22'], false) : '-' ?></td>
                            <td class="num"><?= bccomp($r['PPH4_2'], '0', 2) > 0 ? rupiah($r['PPH4_2'], false) : '-' ?></td>
                            <td class="num"><?= bccomp($r['PPH23'], '0', 2) > 0 ? rupiah($r['PPH23'], false) : '-' ?></td>
                            <td class="num"><?= bccomp($r['PPH21'], '0', 2) > 0 ? rupiah($r['PPH21'], false) : '-' ?></td>
                            <td class="num font-medium"><?= rupiah($r['net_payee'], false) ?></td>
                            <td><?= view_cell('App\Cells\BadgeCell', ['status' => $r['all_deposited'] ? 'deposited' : 'draft', 'label' => $r['all_deposited'] ? 'Disetor' : 'Belum']) ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="13" class="py-10 text-center text-muted-foreground">Belum ada catatan pajak pada periode ini.</td></tr>
                    <?php endif ?>
                </tbody>
                <?php if ($rows !== []): ?>
                    <tfoot>
                        <tr>
                            <td colspan="4">TOTAL</td>
                            <td class="num"><?= rupiah($totals['gross'], false) ?></td>
                            <td class="num"><?= rupiah($totals['dpp'], false) ?></td>
                            <td class="num"><?= rupiah($totals['PPN'], false) ?></td>
                            <td class="num"><?= rupiah($totals['PPH22'], false) ?></td>
                            <td class="num"><?= rupiah($totals['PPH4_2'], false) ?></td>
                            <td class="num"><?= rupiah($totals['PPH23'], false) ?></td>
                            <td class="num"><?= rupiah($totals['PPH21'], false) ?></td>
                            <td class="num"><?= rupiah($totals['net_payee'], false) ?></td>
                            <td></td>
                        </tr>
                    </tfoot>
                <?php endif ?>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
