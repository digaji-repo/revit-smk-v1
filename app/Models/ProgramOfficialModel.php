<?php

declare(strict_types=1);

namespace App\Models;

class ProgramOfficialModel extends BaseAppModel
{
    protected $table         = 'program_officials';
    protected $allowedFields = ['program_id', 'role', 'name', 'nip', 'npwp'];
}
