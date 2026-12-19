<?php

declare(strict_types=1);

namespace App\Models;

class PayeeTaxProfileModel extends BaseAppModel
{
    protected $table         = 'payee_tax_profiles';
    protected $allowedFields = ['payee_id', 'has_npwp', 'npwp', 'tax_group', 'business_type', 'exempt_reason'];
}
