<?php

declare(strict_types=1);

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Libraries\Policy;
use App\Models\UserModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\RedirectResponse;

class UserController extends BaseController
{
    public function index(): string
    {
        $sid   = $this->schoolId();
        $users = $this->db->table('users u')
            ->select('u.id, u.name, u.email, u.is_active, u.last_login_at, su.role, su.id AS membership_id')
            ->join('school_users su', 'su.user_id = u.id')
            ->where('su.school_id', $sid)
            ->orderBy('u.name', 'ASC')
            ->get()->getResultArray();

        return $this->render('master/users', [
            'title' => 'Pengguna & Peran',
            'users' => $users,
            'roles' => Policy::ROLES,
        ]);
    }

    public function store(): RedirectResponse
    {
        if ($r = $this->denyIfCannot('users.manage')) {
            return $r;
        }
        $sid      = $this->schoolId();
        $name     = trim((string) $this->request->getPost('name'));
        $email    = mb_strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $role     = (string) $this->request->getPost('role');

        if ($name === '' || $email === '' || strlen($password) < 8 || ! isset(Policy::ROLES[$role])) {
            return redirect()->back()->with('error', 'Nama, email valid, peran, dan kata sandi minimal 8 karakter wajib diisi.');
        }

        $now      = date('Y-m-d H:i:s');
        $existing = $this->db->table('users')->where('email', $email)->get()->getRowArray();
        if ($existing) {
            $uid = (int) $existing['id'];
        } else {
            $uid = (int) (new UserModel())->insert([
                'name'          => $name,
                'email'         => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'is_active'     => 1,
            ]);
        }

        $mem = $this->db->table('school_users')->where(['school_id' => $sid, 'user_id' => $uid])->get()->getRowArray();
        if ($mem) {
            $this->db->table('school_users')->where('id', (int) $mem['id'])->update(['role' => $role, 'updated_at' => $now]);
        } else {
            $this->db->table('school_users')->insert(['school_id' => $sid, 'user_id' => $uid, 'role' => $role, 'created_at' => $now, 'updated_at' => $now]);
        }
        (new AuditService($this->db))->log('school_users', $uid, 'assign_role', null, ['school_id' => $sid, 'role' => $role]);

        return redirect()->to('/master/pengguna')->with('success', "Pengguna {$name} berhasil disimpan.");
    }

    public function toggleActive(int $id): RedirectResponse
    {
        if ($r = $this->denyIfCannot('users.manage')) {
            return $r;
        }
        if ($id === (int) $this->currentUser['id']) {
            return redirect()->back()->with('error', 'Tidak dapat menonaktifkan akun sendiri.');
        }
        $user = $this->db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }
        (new UserModel())->update($id, ['is_active' => (int) $user['is_active'] ? 0 : 1]);

        return redirect()->to('/master/pengguna')->with('success', 'Status pengguna diperbarui.');
    }
}
