<?php

declare(strict_types=1);

namespace App\Controllers;

class AuditLogController extends BaseController
{
    public function index(): string
    {
        $entity = trim((string) $this->request->getGet('entity'));
        $action = trim((string) $this->request->getGet('action'));

        $builder = $this->db->table('audit_logs a')
            ->select('a.*, u.name AS user_name, u.email AS user_email')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->orderBy('a.id', 'DESC');

        if ($entity !== '') {
            $builder->where('a.entity', $entity);
        }
        if ($action !== '') {
            $builder->where('a.action', $action);
        }

        $logs     = $builder->limit(150)->get()->getResultArray();
        $entities = array_column($this->db->query('SELECT DISTINCT entity FROM audit_logs ORDER BY entity')->getResultArray(), 'entity');

        return $this->render('audit/index', [
            'title'    => 'Jejak Audit',
            'logs'     => $logs,
            'entities' => $entities,
            'entity'   => $entity,
            'action'   => $action,
        ]);
    }
}
