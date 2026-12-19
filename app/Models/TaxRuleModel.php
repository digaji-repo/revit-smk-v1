<?php

declare(strict_types=1);

namespace App\Models;

class TaxRuleModel extends BaseAppModel
{
    protected $table         = 'tax_rules';
    protected $allowedFields = ['tax_type_id', 'code', 'name', 'conditions', 'method', 'rate', 'factor', 'price_includes_tax', 'rounding', 'min_amount', 'valid_from', 'valid_to', 'priority', 'is_active', 'needs_confirmation', 'source_note', 'confirmed_by', 'confirmed_at'];
}
