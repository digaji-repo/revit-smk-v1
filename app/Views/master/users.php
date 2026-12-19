<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Pengguna & Peran</h1>
            <p class="text-xs text-muted-foreground mt-0.5">Kelola akun dan hak akses peran pada <?= esc($activeSchool['name'] ?? '') ?>.</p>
        </div>
        <div x-data="modalSheet(false)">
            <button type="button" @click="show()" class="btn btn-primary btn-sm"><?= lucide('plus', 15) ?> <span>Tambah Pengguna</span></button>
            <div x-show="open" x-cloak @keydown.escape.window="close()" class="fixed inset-0 z-50 flex items-end md:items-center justify-center bg-black/50">
                <div @click.outside="close()" x-ref="dialog" class="w-full md:max-w-md rounded-t-xl md:rounded-lg border border-border bg-card p-5">
                    <h3 class="text-sm font-semibold mb-3">Tambah Pengguna</h3>
                    <form action="<?= site_url('master/pengguna') ?>" method="post" class="space-y-3">
                        <?= csrf_field() ?>
                        <div><label class="form-label">Nama Lengkap *</label><input type="text" name="name" required class="form-input"></div>
                        <div><label class="form-label">Email *</label><input type="email" name="email" required class="form-input"></div>
                        <div><label class="form-label">Kata Sandi (min. 8 karakter) *</label><input type="password" name="password" required minlength="8" class="form-input"></div>
                        <div>
                            <label class="form-label">Peran *</label>
                            <select name="role" class="form-select">
                                <?php foreach ($roles as $rk => $rl): ?>
                                    <option value="<?= esc($rk) ?>"><?= esc($rl) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="close()" class="btn btn-secondary btn-sm">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Login Terakhir</th>
                        <th>Status</th>
                        <th class="w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="font-medium"><?= esc($u['name']) ?></td>
                            <td><?= esc($u['email']) ?></td>
                            <td><span class="badge badge-primary"><?= esc($roles[$u['role']] ?? $u['role']) ?></span></td>
                            <td class="text-xs text-muted-foreground tabular-nums"><?= esc($u['last_login_at'] ?: '-') ?></td>
                            <td><?= view_cell('App\Cells\BadgeCell', ['status' => (int) $u['is_active'] ? 'active' : 'inactive']) ?></td>
                            <td>
                                <?php if ((int) $u['id'] !== (int) ($currentUser['id'] ?? 0)): ?>
                                    <form action="<?= site_url('master/pengguna/' . (int) $u['id'] . '/toggle') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline btn-sm h-7 text-xs">
                                            <?= (int) $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs text-muted-foreground">Akun Anda</span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
