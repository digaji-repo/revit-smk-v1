<?php

declare(strict_types=1);

namespace App\Models;

class TaxTypeModel extends BaseAppModel
{
    protected $table         = 'tax_types';
    protected $allowedFields = ['code', 'name', 'kind', 'deposit_group', 'sort_order', 'is_active'];
}
