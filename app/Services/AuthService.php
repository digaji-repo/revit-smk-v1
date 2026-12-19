<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

final class AuthService
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    /** @return array{ok:bool, error?:string, user?:array} */
    public function attempt(string $email, string $password): array
    {
        $db   = $this->db ?? db_connect();
        $user = $db->table('users')->where('email', mb_strtolower(trim($email)))->get()->getRowArray();

        if (! $user || ! password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Email atau kata sandi tidak sesuai.'];
        }
        if ((int) $user['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'Akun ini sedang dinonaktifkan. Hubungi Admin.'];
        }

        return $this->startSessionForUser($db, $user, 'login');
    }

    /**
     * Login cepat khusus mode development (diblokir di production).
     *
     * @return array{ok:bool, error?:string, user?:array}
     */
    public function attemptQuickDev(string $email): array
    {
        if (ENVIRONMENT !== 'development') {
            return ['ok' => false, 'error' => 'Fitur login cepat hanya tersedia pada mode development.'];
        }
        $db   = $this->db ?? db_connect();
        $user = $db->table('users')->where('email', mb_strtolower(trim($email)))->get()->getRowArray();
        if (! $user || (int) $user['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'Akun contoh tidak ditemukan atau nonaktif.'];
        }

        return $this->startSessionForUser($db, $user, 'quick_login_dev');
    }

    /** @return array{ok:bool, error?:string, user?:array} */
    private function startSessionForUser(BaseConnection $db, array $user, string $auditAction): array
    {
        $memberships = $db->table('school_users su')
            ->select('su.school_id, su.role, s.name AS school_name')
            ->join('schools s', 's.id = su.school_id')
            ->where('su.user_id', (int) $user['id'])
            ->orderBy('su.id', 'ASC')
            ->get()->getResultArray();

        if ($memberships === []) {
            return ['ok' => false, 'error' => 'Akun belum terhubung ke sekolah mana pun. Hubungi Admin.'];
        }

        $firstSchoolId = (int) $memberships[0]['school_id'];
        $firstProgram  = $db->table('programs')
            ->where('school_id', $firstSchoolId)
            ->orderBy('fiscal_year', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        $session = session();
        $session->regenerate(true);
        $session->set([
            'user_id'           => (int) $user['id'],
            'user_name'         => $user['name'],
            'user_email'        => $user['email'],
            'active_school_id'  => $firstSchoolId,
            'active_program_id' => $firstProgram ? (int) $firstProgram['id'] : null,
            'active_role'       => $memberships[0]['role'],
        ]);

        $db->table('users')->where('id', (int) $user['id'])->update(['last_login_at' => date('Y-m-d H:i:s')]);
        (new AuditService($db))->log('users', (int) $user['id'], $auditAction, null, ['email' => $user['email'], 'school_id' => $firstSchoolId], (int) $user['id']);

        return ['ok' => true, 'user' => $user];
    }

    public function logout(): void
    {
        $uid = session()->get('user_id');
        if ($uid) {
            (new AuditService($this->db))->log('users', (int) $uid, 'logout', null, null, (int) $uid);
        }
        session()->destroy();
    }

    public function switchContext(int $userId, int $schoolId, ?int $programId = null): bool
    {
        $db = $this->db ?? db_connect();
        $su = $db->table('school_users')->where(['user_id' => $userId, 'school_id' => $schoolId])->get()->getRowArray();
        if (! $su) {
            // Admin global dapat mengakses sekolah lain jika ia admin di minimal satu sekolah
            $isAdmin = $db->table('school_users')->where(['user_id' => $userId, 'role' => 'admin'])->countAllResults() > 0;
            if (! $isAdmin) {
                return false;
            }
            $role = 'admin';
        } else {
            $role = $su['role'];
        }

        $program = null;
        if ($programId !== null) {
            $program = $db->table('programs')->where(['id' => $programId, 'school_id' => $schoolId])->get()->getRowArray();
        }
        if (! $program) {
            $program = $db->table('programs')->where('school_id', $schoolId)->orderBy('fiscal_year', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray();
        }

        session()->set([
            'active_school_id'  => $schoolId,
            'active_program_id' => $program ? (int) $program['id'] : null,
            'active_role'       => $role,
        ]);

        return true;
    }
}
