<?php

declare(strict_types=1);

namespace App\Models;

class TransactionItemModel extends BaseAppModel
{
    protected $table         = 'transaction_items';
    protected $allowedFields = ['transaction_id', 'line_no', 'category_id', 'item_name', 'qty', 'unit', 'unit_price', 'line_total', 'is_asset', 'rpd_item_id'];
}
