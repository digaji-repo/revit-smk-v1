<?php

declare(strict_types=1);

namespace App\Models;

class UserModel extends BaseAppModel
{
    protected $table         = 'users';
    protected $allowedFields = ['name', 'email', 'password_hash', 'is_active', 'last_login_at'];
}
