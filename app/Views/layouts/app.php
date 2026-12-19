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

$flashToasts = [];
foreach (['success' => 'Berhasil', 'error' => 'Gagal', 'warning' => 'Perhatian', 'info' => 'Informasi'] as $fk => $ftitle) {
    $msg = session()->getFlashdata($fk);
    if ($msg) {
        $flashToasts[] = ['type' => $fk, 'title' => $ftitle, 'message' => (string) $msg];
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= esc(($title ?? 'SIM-REVIT') . ' — SIM Revitalisasi Sekolah') ?></title>
    <link rel="icon" href="<?= base_url('assets/logo/favicon.ico') ?>" sizes="any">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/logo/favicon.svg') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/logo/apple-touch-icon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/app.css') ?>?v=<?= @filemtime(FCPATH . 'assets/app.css') ?: 1 ?>">
    <script>
        (function () {
            if (localStorage.getItem('sim-revit-theme') === 'dark') document.documentElement.classList.add('dark');
            var acc = localStorage.getItem('sim-revit-accent') || 'ios-blue';
            if (['ios-blue', 'soft-green', 'soft-pink', 'terracotta', 'matte-black'].indexOf(acc) === -1) acc = 'ios-blue';
            document.documentElement.setAttribute('data-accent', acc);
        })();
        window.__FLASH_TOASTS__ = <?= json_encode($flashToasts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    </script>
    <script defer src="<?= base_url('assets/app.js') ?>?v=<?= @filemtime(FCPATH . 'assets/app.js') ?: 1 ?>"></script>
</head>
<body class="h-full bg-background text-foreground" x-data>

<div class="min-h-full flex">
    <!-- Mobile Backdrop -->
    <div x-show="$store.sidebar.mobileOpen" x-cloak @click="$store.sidebar.closeMobile()"
         class="fixed inset-0 z-40 bg-black/60 lg:hidden no-print"></div>

    <!-- Collapsible Sidebar (Desktop Icon Rail <-> Full) -->
    <aside :class="[
               $store.sidebar.mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
               $store.sidebar.collapsed ? 'lg:w-[68px]' : 'lg:w-64'
           ]"
           class="fixed inset-y-0 left-0 z-40 w-64 border-r border-border bg-card flex flex-col transition-all duration-200 lg:sticky lg:top-0 lg:h-screen shrink-0 no-print">
        <div class="h-14 px-3 border-b border-border flex items-center justify-between gap-2">
            <a href="<?= site_url('/') ?>" class="flex items-center gap-2.5 min-w-0" :class="$store.sidebar.collapsed ? 'lg:mx-auto' : ''" title="SIM-REVIT">
                <img src="<?= base_url('assets/logo/logo-digaji.png') ?>" alt="Logo Digaji.id" class="h-8 w-8 rounded-md object-contain shrink-0">
                <div class="min-w-0" :class="$store.sidebar.collapsed ? 'lg:hidden' : ''">
                    <div class="text-sm font-semibold leading-tight truncate">SIM-REVIT</div>
                    <div class="text-[11px] text-muted-foreground truncate">Keuangan Revitalisasi</div>
                </div>
            </a>
            <button type="button" @click="$store.sidebar.closeMobile()" class="lg:hidden btn btn-ghost btn-icon h-8 w-8" aria-label="Tutup menu">
                <?= lucide('x', 18) ?>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-2.5 py-3 space-y-4" aria-label="Navigasi Utama">
            <?php foreach ($navGroups as $groupLabel => $items): ?>
                <?php
                $visible = array_filter($items, static fn ($it) => in_array('*', $it['roles'], true) || in_array($role, $it['roles'], true));
                if ($visible === []) {
                    continue;
                }
                ?>
                <div>
                    <div :class="$store.sidebar.collapsed ? 'lg:hidden' : ''"
                         class="px-2.5 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground truncate">
                        <?= esc($groupLabel) ?>
                    </div>
                    <div :class="$store.sidebar.collapsed ? 'hidden lg:block my-2 border-t border-border/70' : 'hidden'"></div>
                    <ul class="space-y-0.5">
                        <?php foreach ($visible as $it): ?>
                            <?php $active = $isActive($it['url']); ?>
                            <li>
                                <a href="<?= site_url($it['url']) ?>"
                                   title="<?= esc($it['label'], 'attr') ?>"
                                   :class="$store.sidebar.collapsed ? 'lg:justify-center lg:px-0' : ''"
                                   class="flex items-center gap-2.5 rounded-md px-2.5 py-2 text-[13px] font-medium transition-colors <?= $active ? 'bg-primary text-primary-foreground' : 'text-foreground/80 hover:bg-accent hover:text-foreground' ?>">
                                    <?= lucide($it['icon'], 18) ?>
                                    <span class="truncate" :class="$store.sidebar.collapsed ? 'lg:hidden' : ''"><?= esc($it['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endforeach ?>
        </nav>

        <?php if ($user): ?>
            <div class="border-t border-border p-2.5 text-xs">
                <div class="flex items-center justify-between gap-2" :class="$store.sidebar.collapsed ? 'lg:justify-center' : ''">
                    <div class="min-w-0" :class="$store.sidebar.collapsed ? 'lg:hidden' : ''">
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
                <!-- Mobile menu toggle -->
                <button type="button" @click="$store.sidebar.openMobile()" class="lg:hidden btn btn-ghost btn-icon h-8 w-8" aria-label="Buka menu">
                    <?= lucide('menu', 18) ?>
                </button>
                <!-- Desktop icon-rail collapse toggle -->
                <button type="button" @click="$store.sidebar.toggleCollapse()"
                        class="hidden lg:inline-flex btn btn-ghost btn-icon h-8 w-8 text-muted-foreground hover:text-foreground"
                        :title="$store.sidebar.collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar menjadi ikon'"
                        aria-label="Toggle sidebar">
                    <span x-show="!$store.sidebar.collapsed"><?= lucide('panel-left-close', 18) ?></span>
                    <span x-show="$store.sidebar.collapsed" x-cloak><?= lucide('panel-left-open', 18) ?></span>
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

                <!-- Pilihan Warna UI (Biru iOS, Monokrom, Emerald, Violet, Amber, Rose) -->
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open"
                            class="btn btn-ghost btn-sm h-8 px-2 gap-1.5 text-xs"
                            title="Pilih warna tema UI" aria-label="Pilih warna tema UI">
                        <span class="h-3.5 w-3.5 rounded-full border border-border shrink-0 bg-primary"></span>
                        <span class="hidden sm:inline text-muted-foreground">Warna</span>
                        <?= lucide('chevron-down', 13, 'text-muted-foreground') ?>
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false"
                         class="absolute right-0 mt-1.5 w-48 rounded-lg border border-border bg-popover p-1.5 z-50">
                        <div class="px-2 py-1 text-[10px] font-semibold uppercase tracking-wider text-muted-foreground">Warna Tema UI</div>
                        <template x-for="c in $store.theme.accents" :key="c.id">
                            <button type="button"
                                    @click="$store.theme.setAccent(c.id); open = false"
                                    class="w-full flex items-center justify-between gap-2 rounded-md px-2.5 py-1.5 text-xs hover:bg-accent transition-colors">
                                <span class="flex items-center gap-2">
                                    <span class="h-3.5 w-3.5 rounded-full border border-black/15 dark:border-white/20 shrink-0" :style="'background:' + c.swatch"></span>
                                    <span x-text="c.label"></span>
                                </span>
                                <span x-show="$store.theme.accent === c.id" class="text-primary"><?= lucide('check', 13) ?></span>
                            </button>
                        </template>
                    </div>
                </div>

                <button type="button" @click="$store.theme.toggle()"
                        class="btn btn-ghost btn-icon h-8 w-8" aria-label="Ubah tema gelap/terang" title="Ubah mode gelap/terang">
                    <span x-show="!$store.theme.dark"><?= lucide('moon', 16) ?></span>
                    <span x-show="$store.theme.dark" x-cloak><?= lucide('sun', 16) ?></span>
                </button>
            </div>
        </header>

        <!-- Content -->
        <main class="flex-1 p-4 md:p-6 max-w-[1440px] w-full mx-auto min-w-0">
            <?= $this->renderSection('content') ?>
        </main>

        <!-- Slim Footer -->
        <footer class="border-t border-border px-4 md:px-6 py-2.5 text-[11px] text-muted-foreground no-print">
            <div class="max-w-[1440px] mx-auto flex flex-wrap items-center justify-between gap-2">
                <span>SIM-REVIT &copy; <?= date('Y') ?> · Sistem Keuangan Program Revitalisasi Sekolah</span>
                <a href="https://digaji.id" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 hover:text-foreground transition-colors">
                    <span>Aplikasi ini dikembangkan oleh</span>
                    <img src="<?= base_url('assets/logo/logo-tulisan-digaji.png') ?>" alt="Digaji.id" class="h-3.5 w-auto block dark:hidden">
                    <img src="<?= base_url('assets/logo/logo-tulisan-digaji-dark.png') ?>" alt="Digaji.id" class="h-3.5 w-auto hidden dark:block">
                </a>
            </div>
        </footer>
    </div>
</div>

<!-- Global Top-Right Alert / Toast Stack (z-[80]) -->
<div class="fixed top-4 right-4 z-[80] flex flex-col gap-2 w-80 max-w-[calc(100vw-2rem)] no-print pointer-events-none" aria-live="polite">
    <template x-for="item in $store.toast.items" :key="item.id">
        <div @mouseenter="$store.toast.pause(item.id)" @mouseleave="$store.toast.resume(item.id)"
             class="pointer-events-auto rounded-lg border border-border bg-popover p-3.5 text-popover-foreground flex items-start gap-2.5 border-l-4 transition-all"
             :class="{
                'border-l-success': item.type === 'success',
                'border-l-destructive': item.type === 'destructive',
                'border-l-warning': item.type === 'warning',
                'border-l-foreground': item.type === 'info'
             }">
            <span class="mt-0.5 shrink-0"
                  :class="{
                      'text-success': item.type === 'success',
                      'text-destructive': item.type === 'destructive',
                      'text-warning': item.type === 'warning',
                      'text-foreground': item.type === 'info'
                  }">
                <template x-if="item.type === 'success'"><?= lucide('check', 16) ?></template>
                <template x-if="item.type === 'destructive' || item.type === 'warning'"><?= lucide('alert-triangle', 16) ?></template>
                <template x-if="item.type === 'info'"><?= lucide('info', 16) ?></template>
            </span>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold" x-text="item.title"></p>
                <p class="text-xs text-muted-foreground mt-0.5 break-words" x-text="item.message"></p>
            </div>
            <button type="button" @click="$store.toast.remove(item.id)" class="text-muted-foreground hover:text-foreground shrink-0" aria-label="Tutup">
                <?= lucide('x', 14) ?>
            </button>
        </div>
    </template>
</div>

<!-- Global Detail Slide-Over Panel (z-50) -->
<div x-show="$store.detailDrawer.open" x-cloak class="fixed inset-0 z-50 flex justify-end bg-black/60 no-print">
    <div @click.outside="$store.detailDrawer.close()"
         class="w-full max-w-xl bg-card border-l border-border h-full flex flex-col">
        <div class="px-5 py-4 border-b border-border flex items-center justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <h3 class="text-sm font-semibold truncate" x-text="$store.detailDrawer.title"></h3>
                <p class="text-xs text-muted-foreground truncate mt-0.5" x-show="$store.detailDrawer.subtitle" x-text="$store.detailDrawer.subtitle"></p>
            </div>
            <button type="button" @click="$store.detailDrawer.close()" class="btn btn-ghost btn-icon h-8 w-8 shrink-0" aria-label="Tutup panel">
                <?= lucide('x', 16) ?>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-5">
            <div x-show="$store.detailDrawer.loading" class="py-12 text-center text-xs text-muted-foreground">Memuat detail...</div>
            <div x-show="!$store.detailDrawer.loading" x-html="$store.detailDrawer.html"></div>
        </div>
    </div>
</div>

<!-- Global Stacked Preview Modal — Level 2 (z-[70], di atas Modal CRUD & Slide-Over) -->
<div x-show="$store.previewModal.open" x-cloak class="fixed inset-0 z-[70] flex items-end md:items-center justify-center bg-black/70 p-0 md:p-4 no-print">
    <div @click.outside="$store.previewModal.close()"
         class="w-full md:max-w-4xl max-h-[92vh] rounded-t-xl md:rounded-lg border border-border bg-card flex flex-col overflow-hidden">
        <div class="px-5 py-3.5 border-b border-border flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <span class="badge badge-neutral text-[10px]">Pratinjau</span>
                <h3 class="text-sm font-semibold truncate" x-text="$store.previewModal.title"></h3>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <template x-if="$store.previewModal.url">
                    <a :href="$store.previewModal.url" target="_blank" class="btn btn-outline btn-sm h-7 text-xs">Buka Tab Baru</a>
                </template>
                <button type="button" @click="$store.previewModal.close()" class="btn btn-ghost btn-icon h-7 w-7" aria-label="Tutup pratinjau">
                    <?= lucide('x', 15) ?>
                </button>
            </div>
        </div>
        <div class="flex-1 overflow-auto p-4 bg-muted/20">
            <template x-if="$store.previewModal.mode === 'iframe'">
                <iframe :src="$store.previewModal.url" class="w-full h-[72vh] rounded border border-border bg-white"></iframe>
            </template>
            <template x-if="$store.previewModal.mode === 'image'">
                <div class="flex justify-center">
                    <img :src="$store.previewModal.url" alt="Lampiran" class="max-h-[72vh] rounded border border-border object-contain">
                </div>
            </template>
            <template x-if="$store.previewModal.mode === 'html'">
                <div x-html="$store.previewModal.html"></div>
            </template>
        </div>
    </div>
</div>

<!-- Command Palette (Ctrl+K) -->
<div x-show="$store.cmd.open" x-cloak @keydown.escape.window="$store.cmd.close()"
     class="fixed inset-0 z-[65] flex items-start justify-center pt-20 px-4 bg-black/60 no-print"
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
