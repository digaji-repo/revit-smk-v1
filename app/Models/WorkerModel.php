<?php

declare(strict_types=1);

namespace App\Models;

class WorkerModel extends BaseAppModel
{
    protected $table         = 'workers';
    protected $allowedFields = ['program_id', 'name', 'gender', 'residence', 'role_code', 'daily_rate', 'nik'];
}
