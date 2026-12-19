<?php

declare(strict_types=1);

namespace App\Models;

class PeriodModel extends BaseAppModel
{
    protected $table         = 'periods';
    protected $allowedFields = ['program_id', 'year', 'month', 'status', 'closed_by', 'closed_at', 'reopen_reason'];
}
