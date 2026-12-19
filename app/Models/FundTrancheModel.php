<?php

declare(strict_types=1);

namespace App\Models;

class FundTrancheModel extends BaseAppModel
{
    protected $table         = 'fund_tranches';
    protected $allowedFields = ['program_id', 'tranche_no', 'percentage', 'planned_amount', 'received_amount', 'received_date', 'status'];
}
