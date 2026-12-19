<?php

declare(strict_types=1);

namespace App\Traits;

use App\Services\AuditService;

/**
 * Trait untuk Model agar setiap insert, update, delete otomatis tercatat ke audit_logs.
 */
trait AuditableTrait
{
    /** @var array<string, array> */
    private array $auditBeforeCache = [];

    protected function initAuditCallbacks(): void
    {
        $this->afterInsert[]  = 'auditAfterInsert';
        $this->beforeUpdate[] = 'auditBeforeUpdate';
        $this->afterUpdate[]  = 'auditAfterUpdate';
        $this->beforeDelete[] = 'auditBeforeDelete';
        $this->afterDelete[]  = 'auditAfterDelete';
    }

    protected function auditAfterInsert(array $data): array
    {
        if (! empty($data['result'])) {
            $id = is_numeric($data['id'] ?? null) ? (int) $data['id'] : null;
            (new AuditService($this->db))->log($this->table, $id, 'create', null, $data['data'] ?? null);
        }

        return $data;
    }

    protected function auditBeforeUpdate(array $data): array
    {
        $ids = (array) ($data['id'] ?? []);
        foreach ($ids as $id) {
            $row = $this->db->table($this->table)->where($this->primaryKey, $id)->get()->getRowArray();
            if ($row) {
                $this->auditBeforeCache[(string) $id] = $row;
            }
        }

        return $data;
    }

    protected function auditAfterUpdate(array $data): array
    {
        if (! empty($data['result'])) {
            $ids = (array) ($data['id'] ?? []);
            $svc = new AuditService($this->db);
            foreach ($ids as $id) {
                $before = $this->auditBeforeCache[(string) $id] ?? null;
                unset($this->auditBeforeCache[(string) $id]);
                $after = $this->db->table($this->table)->where($this->primaryKey, $id)->get()->getRowArray();
                $svc->log($this->table, is_numeric($id) ? (int) $id : null, 'update', $before, $after ?: ($data['data'] ?? null));
            }
        }

        return $data;
    }

    protected function auditBeforeDelete(array $data): array
    {
        $ids = (array) ($data['id'] ?? []);
        foreach ($ids as $id) {
            $row = $this->db->table($this->table)->where($this->primaryKey, $id)->get()->getRowArray();
            if ($row) {
                $this->auditBeforeCache[(string) $id] = $row;
            }
        }

        return $data;
    }

    protected function auditAfterDelete(array $data): array
    {
        if (! empty($data['result'])) {
            $ids = (array) ($data['id'] ?? []);
            $svc = new AuditService($this->db);
            foreach ($ids as $id) {
                $before = $this->auditBeforeCache[(string) $id] ?? null;
                unset($this->auditBeforeCache[(string) $id]);
                $svc->log($this->table, is_numeric($id) ? (int) $id : null, 'delete', $before, null);
            }
        }

        return $data;
    }
}
