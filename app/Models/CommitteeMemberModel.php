<?php

declare(strict_types=1);

namespace App\Models;

class CommitteeMemberModel extends BaseAppModel
{
    protected $table         = 'committee_members';
    protected $allowedFields = ['program_id', 'name', 'nip', 'position', 'rank_gol', 'tax_group', 'npwp', 'bank_account', 'monthly_honor', 'sort_order'];
}
