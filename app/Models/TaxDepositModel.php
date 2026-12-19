<?php

declare(strict_types=1);

namespace App\Models;

class TaxDepositModel extends BaseAppModel
{
    protected $table         = 'tax_deposits';
    protected $allowedFields = ['program_id', 'tax_type_id', 'masa_pajak', 'amount', 'ntpn', 'billing_code', 'deposit_date', 'status', 'created_by'];
}
