<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * Matriks hak akses terpusat untuk 7 peran sistem:
 * admin, bendahara, ketua_p2sp, kepsek, perencana, pengawas, auditor
 */
final class Policy
{
    public const ROLES = [
        'admin'      => 'Admin Sistem',
        'bendahara'  => 'Bendahara P2SP',
        'ketua_p2sp' => 'Ketua P2SP',
        'kepsek'     => 'Kepala Sekolah',
        'perencana'  => 'Perencana',
        'pengawas'   => 'Pengawas',
        'auditor'    => 'Pemeriksa (Read-Only)',
    ];

    /** @var array<string, list<string>> */
    private const PERMISSIONS = [
        'finance.view'     => ['admin', 'bendahara', 'ketua_p2sp', 'kepsek', 'perencana', 'pengawas', 'auditor'],
        'finance.write'    => ['admin', 'bendahara'],
        'finance.approve'  => ['admin', 'ketua_p2sp'],
        'finance.reverse'  => ['admin', 'bendahara'],
        'tax.rules.manage' => ['admin'],
        'tax.deposit'      => ['admin', 'bendahara'],
        'tax.override'     => ['admin', 'bendahara'],
        'period.manage'    => ['admin', 'bendahara'],
        'period.close'     => ['admin', 'bendahara', 'ketua_p2sp'],
        'period.reopen'    => ['admin'],
        'project.write'    => ['admin', 'bendahara'],
        'rpd.write'        => ['admin', 'bendahara', 'perencana'],
        'master.write'     => ['admin', 'bendahara'],
        'schools.manage'   => ['admin'],
        'users.manage'     => ['admin'],
        'import.run'       => ['admin', 'bendahara'],
        'audit.view'       => ['admin', 'ketua_p2sp', 'kepsek', 'auditor'],
        'export.report'    => ['admin', 'bendahara', 'ketua_p2sp', 'kepsek', 'auditor'],
    ];

    public static function can(?string $role, string $ability): bool
    {
        if (! $role) {
            return false;
        }
        $allowed = self::PERMISSIONS[$ability] ?? [];

        return in_array($role, $allowed, true);
    }

    public static function roleLabel(string $role): string
    {
        return self::ROLES[$role] ?? $role;
    }
}
