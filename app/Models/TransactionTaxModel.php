<?php

declare(strict_types=1);

namespace App\Models;

class TransactionTaxModel extends BaseAppModel
{
    protected $table         = 'transaction_taxes';
    protected $allowedFields = ['transaction_id', 'tax_type_id', 'rule_id', 'rule_snapshot', 'base_amount', 'rate', 'tax_amount', 'is_overridden', 'override_reason', 'overridden_by', 'deposit_id'];
}
