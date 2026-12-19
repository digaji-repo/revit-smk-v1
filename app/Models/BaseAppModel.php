<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\AuditableTrait;
use CodeIgniter\Model;

abstract class BaseAppModel extends Model
{
    use AuditableTrait;

    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected bool $auditable = true;

    protected function initialize(): void
    {
        if ($this->auditable) {
            $this->initAuditCallbacks();
        }
    }
}
