<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Pencatat jejak audit (audit_logs). Catatan audit bersifat append-only dan tidak dapat diubah pengguna biasa.
 */
final class AuditService
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    public function log(string $entity, ?int $entityId, string $action, ?array $before = null, ?array $after = null, ?int $userId = null): void
    {
        $db  = $this->db ?? db_connect();
        $now = date('Y-m-d H:i:s');
        $uid = $userId ?? (session()->get('user_id') ? (int) session()->get('user_id') : null);
        $ip  = is_cli() ? 'cli' : (service('request')->getIPAddress() ?: null);

        $sanitize = static function (?array $arr): ?string {
            if ($arr === null) {
                return null;
            }
            unset($arr['password_hash'], $arr['password']);

            return json_encode($arr, JSON_UNESCAPED_UNICODE);
        };

        $db->table('audit_logs')->insert([
            'user_id'    => $uid,
            'entity'     => $entity,
            'entity_id'  => $entityId,
            'action'     => $action,
            'before'     => $sanitize($before),
            'after'      => $sanitize($after),
            'ip'         => $ip,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
