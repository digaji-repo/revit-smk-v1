<?php

declare(strict_types=1);

namespace App\Models;

class AccountModel extends BaseAppModel
{
    protected $table         = 'accounts';
    protected $allowedFields = ['program_id', 'type', 'name', 'bank_name', 'account_no', 'opening_balance', 'opening_date', 'is_active'];
}
