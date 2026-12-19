<?php

declare(strict_types=1);

namespace App\Models;

class TransactionModel extends BaseAppModel
{
    protected $table         = 'transactions';
    protected $allowedFields = ['program_id', 'account_id', 'period_id', 'txn_date', 'direction', 'txn_type', 'category_id', 'doc_no', 'seq_no', 'description', 'amount', 'payee_id', 'transfer_group_id', 'reversal_of_id', 'status', 'created_by', 'approved_by', 'posted_at', 'notes'];
}
