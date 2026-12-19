<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Galeri UI Kit (shadcn/ui Style)</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Komponen View Cell CodeIgniter 4 + Tailwind CSS v3 + Alpine.js 3 + Floating UI + Lucide</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="$store.toast.add({ type: 'success', title: 'Tersimpan', message: 'Contoh toast sukses dengan auto-dismiss 5 detik.' })" class="btn btn-primary btn-sm">
                Tampilkan Toast
            </button>
            <button type="button" @click="$store.theme.toggle()" class="btn btn-secondary btn-sm">
                Ubah Mode Gelap
            </button>
        </div>
    </div>

    <!-- Stat Cards -->
    <section class="space-y-2">
        <h2 class="text-sm font-semibold">Stat Cards</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Saldo Bank', 'value' => rupiah('627439200'), 'sub' => 'Rekening Revitalisasi', 'icon' => 'landmark', 'tone' => 'primary']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Saldo Kas Tunai', 'value' => rupiah('1200450'), 'sub' => 'Kas Bendahara', 'icon' => 'wallet', 'tone' => 'success']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Pajak Belum Disetor', 'value' => rupiah('13728077.71'), 'sub' => '12 transaksi pajak', 'icon' => 'percent', 'tone' => 'warning']) ?>
            <?= view_cell('App\Cells\StatCardCell', ['label' => 'Periode Terkunci', 'value' => '0 / 2', 'sub' => 'Nov - Des 2026', 'icon' => 'lock', 'tone' => 'neutral']) ?>
        </div>
    </section>

    <!-- Alerts & Badges -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="card p-4 space-y-2.5">
            <h2 class="text-sm font-semibold">Alert</h2>
            <?= view_cell('App\Cells\AlertCell', ['type' => 'info', 'title' => 'Informasi', 'message' => 'Saldo awal bulan otomatis diambil dari saldo akhir bulan sebelumnya.']) ?>
            <?= view_cell('App\Cells\AlertCell', ['type' => 'success', 'title' => 'Posting Berhasil', 'message' => 'Nomor bukti 61/BK/2026 berhasil diterbitkan.']) ?>
            <?= view_cell('App\Cells\AlertCell', ['type' => 'warning', 'title' => 'Pagu Mendekati Batas', 'message' => 'Realisasi biaya manajemen sudah mencapai 88% dari pagu.']) ?>
            <?= view_cell('App\Cells\AlertCell', ['type' => 'destructive', 'title' => 'Saldo Tidak Cukup', 'message' => 'Saldo kas tidak cukup. Tarik tunai dari bank terlebih dahulu.']) ?>
        </div>

        <div class="card p-4 space-y-4">
            <div>
                <h2 class="text-sm font-semibold mb-2">Badge Status</h2>
                <div class="flex flex-wrap gap-2">
                    <?= view_cell('App\Cells\BadgeCell', ['status' => 'draft']) ?>
                    <?= view_cell('App\Cells\BadgeCell', ['status' => 'posted']) ?>
                    <?= view_cell('App\Cells\BadgeCell', ['status' => 'open']) ?>
                    <?= view_cell('App\Cells\BadgeCell', ['status' => 'closed']) ?>
                    <?= view_cell('App\Cells\BadgeCell', ['status' => 'deposited']) ?>
                    <?= view_cell('App\Cells\BadgeCell', ['status' => 'confirm']) ?>
                    <?= view_cell('App\Cells\BadgeCell', ['status' => 'overridden']) ?>
                </div>
            </div>
            <div>
                <h2 class="text-sm font-semibold mb-2">Tombol & Tooltip (Floating UI)</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="btn btn-primary btn-sm">Primary</button>
                    <button type="button" class="btn btn-secondary btn-sm">Secondary</button>
                    <button type="button" class="btn btn-outline btn-sm">Outline</button>
                    <button type="button" class="btn btn-ghost btn-sm">Ghost</button>
                    <button type="button" class="btn btn-destructive btn-sm">Destructive</button>
                    <button type="button" disabled class="btn btn-primary btn-sm">Nonaktif</button>
                    <div x-data="floatingTooltip('Tooltip melayang otomatis via Floating UI (jeda 300ms)')" class="relative inline-block">
                        <button type="button" x-ref="trigger" @mouseenter="show()" @mouseleave="hide()" @click="toggle()" class="btn btn-outline btn-sm">
                            Hover Tooltip
                        </button>
                        <div x-ref="tip" x-show="open" x-cloak class="fixed z-50 rounded-md bg-foreground px-2.5 py-1 text-xs text-background max-w-xs" x-text="text"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Inputs: MoneyInput, DatePicker, SearchableSelect, Modal/BottomSheet, Slide-Over -->
    <section class="card p-4 space-y-4">
        <h2 class="text-sm font-semibold">Input Keuangan, DatePicker, Searchable Select, Modal / Bottom Sheet & Slide-Over</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?= view_cell('App\Cells\MoneyInputCell', ['name' => 'demo_amount', 'label' => 'Input Uang (String-Only)', 'value' => '2975000.00', 'required' => true]) ?>
            <?= view_cell('App\Cells\DatePickerCell', ['name' => 'demo_date', 'label' => 'DatePicker Indonesia', 'value' => '2026-12-19', 'min' => '2026-11-01', 'max' => '2026-12-31']) ?>
            <div x-data="searchableSelect({ options: [
                { value: '1', label: 'Tb. Sejahtera', sub: 'Toko · Ber-NPWP' },
                { value: '2', label: 'Tb. Murah Jaya', sub: 'Toko · Ber-NPWP' },
                { value: '3', label: 'Mahanta Rental Teknik', sub: 'Jasa Sewa Alat' }
            ], selected: '1' })" class="relative">
                <label class="form-label">Searchable Select (Penerima)</label>
                <button type="button" @click="open = !open" class="form-input justify-between text-left items-center">
                    <span x-text="selectedLabel || 'Pilih penerima...'"></span>
                    <?= lucide('chevron-down', 14, 'text-muted-foreground') ?>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false"
                     class="absolute z-40 mt-1 w-full rounded-lg border border-border bg-popover p-2 space-y-1">
                    <input type="text" x-model="query" @input="onSearch()" placeholder="Cari toko/penerima..." class="form-input h-8 text-xs">
                    <div class="max-h-40 overflow-y-auto">
                        <template x-for="opt in filtered" :key="opt.value">
                            <button type="button" @click="choose(opt)"
                                    class="w-full text-left rounded px-2.5 py-1.5 text-xs hover:bg-accent flex flex-col">
                                <span class="font-medium" x-text="opt.label"></span>
                                <span class="text-[11px] text-muted-foreground" x-text="opt.sub"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-2 pt-2">
            <!-- Modal / Draggable Bottom Sheet -->
            <div x-data="modalSheet(false)">
                <button type="button" @click="show()" class="btn btn-outline btn-sm">Buka Modal / Bottom Sheet (Mobile)</button>
                <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                    <div @click.outside="close()" x-ref="dialog"
                         @touchstart="onTouchStart($event)" @touchmove="onTouchMove($event)" @touchend="onTouchEnd()"
                         :style="dragY > 0 ? `transform: translateY(${dragY}px)` : ''"
                         class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5 transition-transform">
                        <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-muted md:hidden"></div>
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-semibold">Konfirmasi Pembalikan Transaksi</h3>
                            <button type="button" data-close @click="close()" class="btn btn-ghost btn-icon h-7 w-7"><?= lucide('x', 15) ?></button>
                        </div>
                        <p class="text-xs text-muted-foreground mb-3">Modal Level 1 (CRUD) yang dapat membuka Modal Level 2 (Preview Bertingkat) di atasnya.</p>
                        <textarea class="form-textarea mb-3" placeholder="Alasan pembalikan (wajib diisi)..."></textarea>
                        <div class="flex flex-wrap justify-between gap-2">
                            <button type="button" @click="$store.previewModal.openHtml('Pratinjau Level 2 (Modal Bertingkat)', '<div class=\'p-3 text-xs space-y-2\'><p class=\'font-semibold\'>Contoh Modal Bertingkat (z-70)</p><p class=\'text-muted-foreground\'>Modal pratinjau ini tampil di atas Modal CRUD Level 1 tanpa menutup form yang sedang diisi.</p></div>')" class="btn btn-outline btn-sm">Buka Preview Bertingkat</button>
                            <div class="flex gap-2">
                                <button type="button" @click="forceClose()" class="btn btn-secondary btn-sm">Batal</button>
                                <button type="button" @click="forceClose(); $store.toast.add({type:'info', title:'Contoh', message:'Aksi dijalankan.'})" class="btn btn-destructive btn-sm">Konfirmasi</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Slide-over -->
            <div x-data="{ open: false }">
                <button type="button" @click="open = true" class="btn btn-outline btn-sm">Buka Slide-Over Panel</button>
                <div x-show="open" x-cloak @keydown.escape.window="open = false" class="fixed inset-0 z-50 flex justify-end bg-black/50">
                    <div @click.outside="open = false" class="w-full max-w-lg bg-card border-l border-border h-full flex flex-col">
                        <div class="px-5 py-4 border-b border-border flex items-center justify-between">
                            <h3 class="text-sm font-semibold">Detail Transaksi (Slide-Over)</h3>
                            <button type="button" @click="open = false" class="btn btn-ghost btn-icon h-7 w-7"><?= lucide('x', 15) ?></button>
                        </div>
                        <div class="p-5 flex-1 overflow-y-auto text-xs text-muted-foreground">
                            Panel slide-over lebar 512px di desktop dan layar penuh di mobile, ideal untuk form input rincian barang & pratinjau pajak.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Responsive Data Table (Desktop Table -> Mobile Cards) with Bulk Select -->
    <section class="card overflow-hidden" x-data="bulkTable(['1','2','3'])">
        <div class="px-4 py-3 border-b border-border flex items-center justify-between gap-2">
            <h2 class="text-sm font-semibold">Tabel Data Responsif + Aksi Massal</h2>
            <div x-show="selected.length > 0" x-cloak class="flex items-center gap-2 text-xs">
                <span class="font-medium" x-text="selected.length + ' dipilih'"></span>
                <button type="button" @click="clear()" class="btn btn-ghost btn-sm h-7">Bersihkan</button>
            </div>
        </div>
        <div class="hidden md:block table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-8"><input type="checkbox" :checked="allSelected" @change="toggleAll()"></th>
                        <th>No. Bukti</th>
                        <th>Tanggal</th>
                        <th>Uraian</th>
                        <th class="text-right">Jumlah</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $demoRows = [
                        ['1', '9/BK/2026', '2026-11-25', 'Pembayaran Material dari Tb. Sejahtera', '73444000.00', 'posted'],
                        ['2', '12/BK/2026', '2026-11-25', 'Pembayaran Material dari Tb. Putra Mas Jaya', '20667500.00', 'posted'],
                        ['3', '16/BK/2026', '2026-11-25', 'Pembayaran Upah Tenaga Kerja Minggu 1', '45200000.00', 'draft'],
                    ];
                    foreach ($demoRows as [$id, $no, $dt, $desc, $amt, $st]):
                    ?>
                        <tr>
                            <td><input type="checkbox" :checked="selected.includes('<?= $id ?>')" @change="toggle('<?= $id ?>')"></td>
                            <td class="font-medium tabular-nums"><?= esc($no) ?></td>
                            <td class="tabular-nums"><?= esc(tgl_indo($dt)) ?></td>
                            <td><?= esc($desc) ?></td>
                            <td class="num font-medium"><?= rupiah($amt) ?></td>
                            <td><?= view_cell('App\Cells\BadgeCell', ['status' => $st]) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <div class="md:hidden divide-y divide-border">
            <?php foreach ($demoRows as [$id, $no, $dt, $desc, $amt, $st]): ?>
                <div class="p-3.5 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold tabular-nums"><?= esc($no) ?> · <?= esc(tgl_indo($dt)) ?></span>
                        <?= view_cell('App\Cells\BadgeCell', ['status' => $st]) ?>
                    </div>
                    <p class="text-xs text-foreground"><?= esc($desc) ?></p>
                    <p class="text-sm font-semibold tabular-nums"><?= rupiah($amt) ?></p>
                </div>
            <?php endforeach ?>
        </div>
    </section>

    <!-- Empty State -->
    <section>
        <?= view_cell('App\Cells\EmptyStateCell', ['title' => 'Contoh Empty State', 'description' => 'Tampilan kosong saat belum ada catatan transaksi pada periode yang dipilih.']) ?>
    </section>
</div>

<?= $this->endSection() ?>
