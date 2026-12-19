<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold tracking-tight">Pembiayaan Manajemen (Bobot & Pagu)</h1>
        <p class="text-xs text-muted-foreground mt-0.5">Pembagian pagu Pengelolaan, Perencanaan, dan Pengawasan berdasarkan bobot persen (BR-11).</p>
    </div>

    <?php
    $ratio = bccomp($totalCeiling, '0', 2) > 0 ? (float) bcdiv(bcmul($opRealized, '100', 4), $totalCeiling, 2) : 0;
    ?>
    <?php if ($ratio >= 90): ?>
        <?= view_cell('App\Cells\AlertCell', [
            'type'    => $ratio > 100 ? 'destructive' : 'warning',
            'title'   => $ratio > 100 ? 'Realisasi Operasional Melewati Total Pagu Manajemen' : 'Realisasi Mendekati Pagu Manajemen',
            'message' => 'Realisasi biaya operasional saat ini ' . rupiah($opRealized) . ' (' . number_format($ratio, 1) . '% dari total pagu ' . rupiah($totalCeiling) . ').',
        ]) ?>
    <?php endif ?>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Total Pagu Manajemen', 'value' => rupiah($totalCeiling), 'icon' => 'pie-chart', 'tone' => 'primary']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Realisasi Operasional (d)', 'value' => rupiah($opRealized), 'sub' => number_format($ratio, 1) . '% dari total pagu', 'icon' => 'wallet', 'tone' => $ratio > 100 ? 'destructive' : 'success']) ?>
        <?= view_cell('App\Cells\StatCardCell', ['label' => 'Sisa Pagu Operasional', 'value' => rupiah(bcsub($totalCeiling, $opRealized, 2)), 'icon' => 'shield-check']) ?>
    </div>

    <div class="space-y-4">
        <?php foreach ($sections as $sec):
            $sLines = $bySection[$sec['section']] ?? [];
        ?>
            <div class="card overflow-hidden">
                <div class="px-4 py-3 border-b border-border flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold uppercase tracking-wide">Seksi <?= esc($sec['section']) ?></h2>
                        <?php if (! empty($sec['note'])): ?><p class="text-[11px] text-muted-foreground"><?= esc($sec['note']) ?></p><?php endif ?>
                    </div>
                    <?php if ($can('master.write')): ?>
                        <form action="<?= site_url('biaya-manajemen/seksi/' . (int) $sec['id']) ?>" method="post" class="flex items-center gap-2">
                            <?= csrf_field() ?>
                            <input type="text" name="total_amount" value="<?= esc((string) $sec['total_amount']) ?>" class="form-input h-8 text-xs text-right tabular-nums w-40">
                            <button type="submit" class="btn btn-secondary btn-sm h-8">Simpan Pagu</button>
                        </form>
                    <?php endif ?>
                </div>
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead><tr><th class="w-20">Kode</th><th>Uraian Pos Biaya</th><th class="text-right w-28">Bobot</th><th class="text-right w-44">Pagu Maksimal (Rp)</th></tr></thead>
                        <tbody>
                            <?php foreach ($sLines as $l): ?>
                                <tr>
                                    <td class="font-mono text-xs"><?= esc($l['code']) ?></td>
                                    <td><?= esc($l['description']) ?></td>
                                    <td class="num"><?= number_format(((float) $l['weight']) * 100, 1) ?>%</td>
                                    <td class="num font-semibold"><?= rupiah($l['ceiling_amount'], false) ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">Total Seksi <?= esc(ucfirst($sec['section'])) ?></td>
                                <td class="num">100,0%</td>
                                <td class="num"><?= rupiah($sec['total_amount'], false) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</div>

<?= $this->endSection() ?>
