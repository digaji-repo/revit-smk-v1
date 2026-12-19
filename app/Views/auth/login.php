<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<?php
$devPassword = ENVIRONMENT === 'development' ? (string) (getenv('SEED_PASSWORD') ?: 'Password123!') : '';
?>

<div class="card p-6 space-y-5"
     x-data="{
         email: '<?= esc(old('email') ?: '', 'js') ?>',
         password: '',
         showPass: false,
         fillAccount(em, pw) {
             this.email = em;
             this.password = pw;
             this.$nextTick(() => this.$refs.submitBtn?.focus());
         }
     }">
    <div class="flex items-center gap-3">
        <img src="<?= base_url('assets/logo/logo-digaji.png') ?>" alt="Logo Digaji.id" class="h-10 w-10 rounded-lg object-contain shrink-0">
        <div>
            <h1 class="text-base font-semibold tracking-tight">SIM Revitalisasi Sekolah</h1>
            <p class="text-xs text-muted-foreground">Sistem Pengelolaan Keuangan Program Revitalisasi</p>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <?= view_cell('App\Cells\AlertCell', ['type' => 'destructive', 'title' => 'Gagal Masuk', 'message' => (string) session()->getFlashdata('error'), 'dismissible' => false]) ?>
    <?php endif ?>
    <?php if (session()->getFlashdata('success')): ?>
        <?= view_cell('App\Cells\AlertCell', ['type' => 'success', 'title' => 'Info', 'message' => (string) session()->getFlashdata('success'), 'dismissible' => false]) ?>
    <?php endif ?>
    <?php if (session()->getFlashdata('warning')): ?>
        <?= view_cell('App\Cells\AlertCell', ['type' => 'warning', 'title' => 'Perhatian', 'message' => (string) session()->getFlashdata('warning'), 'dismissible' => false]) ?>
    <?php endif ?>

    <form action="<?= site_url('login') ?>" method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" x-model="email" required autofocus
                   placeholder="bendahara@contoh.test" class="form-input">
        </div>
        <div>
            <label for="password" class="form-label">Kata Sandi</label>
            <div class="relative">
                <input :type="showPass ? 'text' : 'password'" id="password" name="password" x-model="password" required
                       placeholder="••••••••" class="form-input pr-10">
                <button type="button" @click="showPass = !showPass"
                        class="absolute inset-y-0 right-0 flex items-center px-2.5 text-muted-foreground hover:text-foreground"
                        :title="showPass ? 'Sembunyikan sandi' : 'Lihat sandi'" aria-label="Tampilkan atau sembunyikan kata sandi">
                    <?= lucide('eye', 15) ?>
                </button>
            </div>
        </div>
        <button type="submit" x-ref="submitBtn" class="btn btn-primary w-full">Masuk ke Sistem</button>
    </form>

    <?php if (ENVIRONMENT === 'development'): ?>
        <div class="border-t border-border pt-4 space-y-2.5">
            <div class="flex items-center justify-between text-[11px] text-muted-foreground">
                <span class="font-semibold text-foreground">Isi Akun Cepat (Mode Development)</span>
                <span class="badge badge-warning text-[10px] py-0">DEV</span>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button"
                        @click="fillAccount('admin@contoh.test', '<?= esc($devPassword, 'js') ?>')"
                        class="btn btn-outline btn-sm w-full">
                    <?= lucide('shield-check', 14) ?> <span>Admin</span>
                </button>
                <button type="button"
                        @click="fillAccount('bendahara@contoh.test', '<?= esc($devPassword, 'js') ?>')"
                        class="btn btn-outline btn-sm w-full">
                    <?= lucide('wallet', 14) ?> <span>Bendahara</span>
                </button>
            </div>
            <p class="text-[11px] text-muted-foreground">
                Klik untuk mengisi Email &amp; Kata Sandi (tetap bisa diedit). Otomatis disembunyikan saat <code>CI_ENVIRONMENT = production</code>.
            </p>
        </div>
    <?php endif ?>
</div>

<div class="mt-4 flex items-center justify-center gap-1.5 text-[11px] text-muted-foreground">
    <span>Aplikasi ini dikembangkan oleh</span>
    <a href="https://digaji.id" target="_blank" rel="noopener noreferrer" class="inline-flex items-center">
        <img src="<?= base_url('assets/logo/logo-tulisan-digaji.png') ?>" alt="Digaji.id" class="h-3.5 w-auto block dark:hidden">
        <img src="<?= base_url('assets/logo/logo-tulisan-digaji-dark.png') ?>" alt="Digaji.id" class="h-3.5 w-auto hidden dark:block">
    </a>
</div>

<?= $this->endSection() ?>
