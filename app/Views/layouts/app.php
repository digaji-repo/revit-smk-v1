<?php
/** @var string $title */
$user           = $currentUser ?? null;
$role           = $currentRole ?? '';
$activeSchool   = $activeSchool ?? null;
$activeProgram  = $activeProgram ?? null;
$userSchools    = $userSchools ?? [];
$schoolPrograms = $schoolPrograms ?? [];
$currentUri     = trim(uri_string(), '/');

$navGroups = [
    'Utama' => [
        ['label' => 'Dashboard', 'url' => '/', 'icon' => 'layout-dashboard', 'roles' => ['*']],
    ],
    'Buku Keuangan' => [
        ['label' => 'Buku Bank', 'url' => 'buku-bank', 'icon' => 'landmark', 'roles' => ['*']],
        ['label' => 'Buku Kas Tunai (BKT)', 'url' => 'bkt', 'icon' => 'wallet', 'roles' => ['*']],
        ['label' => 'Buku Kas Umum (BKU)', 'url' => 'bku', 'icon' => 'book-open', 'roles' => ['*']],
        ['label' => 'Kuitansi', 'url' => 'kuitansi', 'icon' => 'receipt', 'roles' => ['*']],
    ],
    'Pajak & Laporan' => [
        ['label' => 'Buku Pajak', 'url' => 'pajak', 'icon' => 'percent', 'roles' => ['*']],
        ['label' => 'Bukti Setor & NTPN', 'url' => 'pajak/setor', 'icon' => 'shield-check', 'roles' => ['*']],
        ['label' => 'Laporan Bulanan', 'url' => 'laporan/bulanan', 'icon' => 'file-spreadsheet', 'roles' => ['*']],
        ['label' => 'Periode & Kunci Bulan', 'url' => 'periode', 'icon' => 'lock', 'roles' => ['admin', 'bendahara', 'ketua_p2sp', 'kepsek', 'auditor']],
    ],
    'Pendukung Proyek' => [
        ['label' => 'Honor Panitia', 'url' => 'honor', 'icon' => 'users', 'roles' => ['*']],
        ['label' => 'Upah & Absensi Tukang', 'url' => 'upah', 'icon' => 'hard-hat', 'roles' => ['*']],
        ['label' => 'Buku Inventaris', 'url' => 'inventaris', 'icon' => 'package', 'roles' => ['*']],
        ['label' => 'RPD & Realisasi', 'url' => 'rpd', 'icon' => 'clipboard-list', 'roles' => ['*']],
        ['label' => 'Biaya Manajemen', 'url' => 'biaya-manajemen', 'icon' => 'pie-chart', 'roles' => ['*']],
        ['label' => 'Impor Excel', 'url' => 'impor', 'icon' => 'upload', 'roles' => ['admin', 'bendahara']],
    ],
    'Master & Pengaturan' => [
        ['label' => 'Sekolah & Program', 'url' => 'master/sekolah', 'icon' => 'building', 'roles' => ['admin', 'bendahara', 'ketua_p2sp', 'kepsek']],
        ['label' => 'Penerima / Toko', 'url' => 'master/penerima', 'icon' => 'store', 'roles' => ['admin', 'bendahara', 'ketua_p2sp', 'kepsek', 'auditor']],
        ['label' => 'Rekening & Tahap', 'url' => 'master/rekening', 'icon' => 'arrow-right-left', 'roles' => ['admin', 'bendahara', 'ketua_p2sp', 'kepsek']],
        ['label' => 'Aturan Pajak', 'url' => 'pengaturan/pajak', 'icon' => 'settings', 'roles' => ['admin', 'bendahara', 'auditor']],
        ['label' => 'Pengguna & Peran', 'url' => 'master/pengguna', 'icon' => 'users', 'roles' => ['admin']],
        ['label' => 'Jejak Audit', 'url' => 'audit', 'icon' => 'history', 'roles' => ['admin', 'ketua_p2sp', 'kepsek', 'auditor']],
        ['label' => 'Galeri UI Kit', 'url' => 'ui', 'icon' => 'sparkles', 'roles' => ['admin', 'bendahara']],
    ],
];

$isActive = static function (string $url) use ($currentUri): bool {
    $u = trim($url, '/');
    if ($u === '') {
        return $currentUri === '' || $currentUri === 'dashboard';
    }
    return $currentUri === $u || str_starts_with($currentUri, $u . '/');
};
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= esc(($title ?? 'SIM-REVIT') . ' — SIM Revitalisasi Sekolah') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>">
    <script defer src="<?= base_url('assets/app.js') ?>"></script>
</head>
<body class="h-full bg-background text-foreground" x-data="{ sidebarOpen: false }">

<div class="min-h-full flex">
    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-black/50 lg:hidden no-print"></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-50 w-64 border-r border-border bg-card flex flex-col transition-transform duration-150 lg:static lg:z-auto no-print">
        <div class="h-14 px-4 border-b border-border flex items-center justify-between gap-2">
            <a href="<?= site_url('/') ?>" class="flex items-center gap-2.5 min-w-0">
                <span class="h-8 w-8 rounded-md bg-primary text-primary-foreground flex items-center justify-center font-bold text-xs shrink-0">SR</span>
                <div class="min-w-0">
                    <div class="text-sm font-semibold leading-tight truncate">SIM-REVIT</div>
                    <div class="text-[11px] text-muted-foreground truncate">Keuangan Revitalisasi</div>
                </div>
            </a>
            <button type="button" @click="sidebarOpen = false" class="lg:hidden btn btn-ghost btn-icon h-8 w-8" aria-label="Tutup menu">
                <?= lucide('x', 18) ?>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-5" aria-label="Navigasi Utama">
            <?php foreach ($navGroups as $groupLabel => $items): ?>
                <?php
                $visible = array_filter($items, static fn ($it) => in_array('*', $it['roles'], true) || in_array($role, $it['roles'], true));
                if ($visible === []) {
                    continue;
                }
                ?>
                <div>
                    <div class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                        <?= esc($groupLabel) ?>
                    </div>
                    <ul class="space-y-0.5">
                        <?php foreach ($visible as $it): ?>
                            <?php $active = $isActive($it['url']); ?>
                            <li>
                                <a href="<?= site_url($it['url']) ?>"
                                   class="flex items-center gap-2.5 rounded-md px-2.5 py-2 text-[13px] font-medium transition-colors <?= $active ? 'bg-primary text-primary-foreground' : 'text-foreground/80 hover:bg-accent hover:text-foreground' ?>">
                                    <?= lucide($it['icon'], 18) ?>
                                    <span class="truncate"><?= esc($it['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endforeach ?>
        </nav>

        <?php if ($user): ?>
            <div class="border-t border-border p-3 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-medium truncate"><?= esc($user['name']) ?></div>
                        <div class="text-muted-foreground uppercase tracking-wide text-[10px]"><?= esc(str_replace('_', ' ', $role)) ?></div>
                    </div>
                    <form action="<?= site_url('logout') ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-icon h-8 w-8 text-muted-foreground hover:text-destructive" title="Keluar" aria-label="Keluar">
                            <?= lucide('log-out', 16) ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif ?>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Topbar -->
        <header class="sticky top-0 z-30 h-14 border-b border-border bg-background/95 backdrop-blur px-4 flex items-center justify-between gap-3 no-print">
            <div class="flex items-center gap-2 min-w-0">
                <button type="button" @click="sidebarOpen = true" class="lg:hidden btn btn-ghost btn-icon h-8 w-8" aria-label="Buka menu">
                    <?= lucide('menu', 18) ?>
                </button>

                <?php if ($activeSchool): ?>
                    <form action="<?= site_url('context/switch') ?>" method="post" class="flex items-center gap-2 min-w-0">
                        <?= csrf_field() ?>
                        <select name="school_id" onchange="this.form.submit()" aria-label="Pilih Sekolah"
                                class="form-select h-8 text-xs max-w-[180px] sm:max-w-[240px] py-0">
                            <?php foreach ($userSchools as $sc): ?>
                                <option value="<?= (int) $sc['id'] ?>" <?= (int) $sc['id'] === (int) $activeSchool['id'] ? 'selected' : '' ?>>
                                    <?= esc($sc['name']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                        <?php if (count($schoolPrograms) > 0): ?>
                            <select name="program_id" onchange="this.form.submit()" aria-label="Pilih Program"
                                    class="hidden sm:block form-select h-8 text-xs max-w-[220px] py-0">
                                <?php foreach ($schoolPrograms as $pr): ?>
                                    <option value="<?= (int) $pr['id'] ?>" <?= $activeProgram && (int) $pr['id'] === (int) $activeProgram['id'] ? 'selected' : '' ?>>
                                        <?= esc($pr['name']) ?> (<?= esc((string) $pr['fiscal_year']) ?>)
                                    </option>
                                <?php endforeach ?>
                            </select>
                        <?php endif ?>
                    </form>
                <?php endif ?>
            </div>

            <div class="flex items-center gap-1.5">
                <button type="button" @click="$store.cmd.toggle()"
                        class="hidden md:inline-flex items-center gap-2 h-8 px-2.5 rounded-md border border-border bg-muted/50 text-xs text-muted-foreground hover:text-foreground">
                    <?= lucide('search', 14) ?>
                    <span>Cari cepat...</span>
                    <kbd class="rounded border border-border bg-background px-1 text-[10px] font-mono">Ctrl K</kbd>
                </button>

                <button type="button" @click="$store.theme.toggle()"
                        class="btn btn-ghost btn-icon h-8 w-8" aria-label="Ubah tema gelap/terang" title="Ubah tema">
                    <span x-show="!$store.theme.dark"><?= lucide('moon', 16) ?></span>
                    <span x-show="$store.theme.dark" x-cloak><?= lucide('sun', 16) ?></span>
                </button>
            </div>
        </header>

        <!-- Content -->
        <main class="flex-1 p-4 md:p-6 max-w-[1440px] w-full mx-auto">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="mb-4"><?= view_cell('App\Cells\AlertCell', ['type' => 'success', 'title' => 'Berhasil', 'message' => (string) session()->getFlashdata('success')]) ?></div>
            <?php endif ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="mb-4"><?= view_cell('App\Cells\AlertCell', ['type' => 'destructive', 'title' => 'Gagal', 'message' => (string) session()->getFlashdata('error')]) ?></div>
            <?php endif ?>
            <?php if (session()->getFlashdata('warning')): ?>
                <div class="mb-4"><?= view_cell('App\Cells\AlertCell', ['type' => 'warning', 'title' => 'Perhatian', 'message' => (string) session()->getFlashdata('warning')]) ?></div>
            <?php endif ?>

            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>

<!-- Global Toast Stack -->
<div class="fixed top-4 right-4 z-[60] flex flex-col gap-2 w-80 max-w-[calc(100vw-2rem)] no-print" aria-live="polite">
    <template x-for="item in $store.toast.items" :key="item.id">
        <div @mouseenter="$store.toast.pause(item.id)" @mouseleave="$store.toast.resume(item.id)"
             class="rounded-lg border border-border bg-popover p-3.5 text-popover-foreground flex items-start gap-2.5"
             :class="{
                'border-success/40': item.type === 'success',
                'border-destructive/40': item.type === 'destructive',
                'border-warning/40': item.type === 'warning'
             }">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold" x-text="item.title"></p>
                <p class="text-xs text-muted-foreground mt-0.5" x-text="item.message"></p>
            </div>
            <button type="button" @click="$store.toast.remove(item.id)" class="text-muted-foreground hover:text-foreground">
                <?= lucide('x', 14) ?>
            </button>
        </div>
    </template>
</div>

<!-- Command Palette (Ctrl+K) -->
<div x-show="$store.cmd.open" x-cloak @keydown.escape.window="$store.cmd.close()"
     class="fixed inset-0 z-50 flex items-start justify-center pt-20 px-4 bg-black/50 no-print"
     x-data="{
         q: '',
         links: [
             { label: 'Dashboard', url: '<?= site_url('/') ?>', group: 'Utama' },
             { label: 'Buku Bank', url: '<?= site_url('buku-bank') ?>', group: 'Keuangan' },
             { label: 'Buku Kas Tunai (BKT)', url: '<?= site_url('bkt') ?>', group: 'Keuangan' },
             { label: 'Buku Kas Umum (BKU)', url: '<?= site_url('bku') ?>', group: 'Keuangan' },
             { label: 'Kuitansi', url: '<?= site_url('kuitansi') ?>', group: 'Keuangan' },
             { label: 'Buku Pembantu Pajak', url: '<?= site_url('pajak') ?>', group: 'Pajak' },
             { label: 'Bukti Setor & NTPN', url: '<?= site_url('pajak/setor') ?>', group: 'Pajak' },
             { label: 'Laporan Keuangan Bulanan', url: '<?= site_url('laporan/bulanan') ?>', group: 'Laporan' },
             { label: 'Honor Panitia', url: '<?= site_url('honor') ?>', group: 'Proyek' },
             { label: 'Upah & Absensi Tukang', url: '<?= site_url('upah') ?>', group: 'Proyek' },
             { label: 'Buku Inventaris', url: '<?= site_url('inventaris') ?>', group: 'Proyek' },
             { label: 'RPD & Realisasi', url: '<?= site_url('rpd') ?>', group: 'Proyek' },
             { label: 'Biaya Manajemen', url: '<?= site_url('biaya-manajemen') ?>', group: 'Proyek' },
             { label: 'Impor Excel', url: '<?= site_url('impor') ?>', group: 'Alat' },
             { label: 'Pengaturan Aturan Pajak', url: '<?= site_url('pengaturan/pajak') ?>', group: 'Pengaturan' },
             { label: 'Periode & Kunci Bulan', url: '<?= site_url('periode') ?>', group: 'Pengaturan' },
             { label: 'Jejak Audit', url: '<?= site_url('audit') ?>', group: 'Kontrol' }
         ],
         get filtered() {
             if (!this.q.trim()) return this.links;
             const s = this.q.toLowerCase();
             return this.links.filter(l => l.label.toLowerCase().includes(s) || l.group.toLowerCase().includes(s));
         }
     }">
    <div @click.outside="$store.cmd.close()" class="w-full max-w-lg rounded-lg border border-border bg-popover overflow-hidden">
        <div class="flex items-center border-b border-border px-3">
            <?= lucide('search', 16, 'text-muted-foreground') ?>
            <input type="text" x-model="q" x-init="$watch('$store.cmd.open', v => v && $nextTick(() => $el.focus()))"
                   placeholder="Ketik nama menu atau laporan..."
                   class="w-full h-11 bg-transparent px-3 text-sm focus:outline-none">
            <button type="button" @click="$store.cmd.close()" class="text-xs text-muted-foreground">ESC</button>
        </div>
        <div class="max-h-72 overflow-y-auto p-1.5">
            <template x-for="item in filtered" :key="item.url">
                <a :href="item.url" class="flex items-center justify-between rounded-md px-3 py-2 text-sm hover:bg-accent">
                    <span x-text="item.label"></span>
                    <span class="text-xs text-muted-foreground" x-text="item.group"></span>
                </a>
            </template>
            <div x-show="filtered.length === 0" class="py-6 text-center text-xs text-muted-foreground">
                Tidak ada menu yang cocok.
            </div>
        </div>
    </div>
</div>

</body>
</html>
