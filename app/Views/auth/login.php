<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<div class="card p-6 space-y-5">
    <div class="flex items-center gap-3">
        <span class="h-10 w-10 rounded-lg bg-primary text-primary-foreground flex items-center justify-center font-bold text-sm">SR</span>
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
            <input type="email" id="email" name="email" value="<?= esc(old('email') ?: '') ?>" required autofocus
                   placeholder="bendahara@contoh.test" class="form-input">
        </div>
        <div>
            <label for="password" class="form-label">Kata Sandi</label>
            <input type="password" id="password" name="password" required placeholder="••••••••" class="form-input">
        </div>
        <button type="submit" class="btn btn-primary w-full">Masuk ke Sistem</button>
    </form>

    <?php if (ENVIRONMENT === 'development'): ?>
        <div class="border-t border-border pt-4 space-y-2.5">
            <div class="flex items-center justify-between text-[11px] text-muted-foreground">
                <span class="font-semibold text-foreground">Login Cepat (Mode Development)</span>
                <span class="badge badge-warning text-[10px] py-0">DEV ONLY</span>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <form action="<?= site_url('login/quick') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="quick_role" value="admin">
                    <button type="submit" class="btn btn-outline btn-sm w-full">
                        <?= lucide('shield-check', 14) ?> <span>Admin</span>
                    </button>
                </form>
                <form action="<?= site_url('login/quick') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="quick_role" value="bendahara">
                    <button type="submit" class="btn btn-outline btn-sm w-full">
                        <?= lucide('wallet', 14) ?> <span>Bendahara</span>
                    </button>
                </form>
            </div>
            <p class="text-[11px] text-muted-foreground">
                Tombol ini otomatis disembunyikan saat <code>CI_ENVIRONMENT = production</code>.
            </p>
        </div>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
