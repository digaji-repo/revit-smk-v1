<?php

declare(strict_types=1);

namespace App\Models;

class ProgramModel extends BaseAppModel
{
    protected $table         = 'programs';
    protected $allowedFields = ['school_id', 'name', 'committee_name', 'fiscal_year', 'total_budget', 'status', 'start_date', 'end_date', 'funding_source', 'doc_no_format', 'require_approval'];
}
