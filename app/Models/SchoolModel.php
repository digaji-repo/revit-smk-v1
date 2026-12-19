<?php

declare(strict_types=1);

namespace App\Models;

class SchoolModel extends BaseAppModel
{
    protected $table         = 'schools';
    protected $allowedFields = ['npsn', 'name', 'address', 'kecamatan', 'kabupaten', 'provinsi', 'signature_city'];
}
