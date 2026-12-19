<?php

declare(strict_types=1);

namespace App\Models;

class PayeeModel extends BaseAppModel
{
    protected $table         = 'payees';
    protected $allowedFields = ['school_id', 'name', 'owner_name', 'kind', 'nik', 'address', 'bank_account', 'note'];
}
