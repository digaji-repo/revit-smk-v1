<?php

declare(strict_types=1);

namespace App\Models;

class AssetModel extends BaseAppModel
{
    protected $table         = 'assets';
    protected $allowedFields = ['program_id', 'acquired_date', 'bast_no', 'name', 'brand', 'spec', 'qty', 'unit', 'unit_price', 'acquisition_value', 'condition', 'transaction_item_id'];
}
