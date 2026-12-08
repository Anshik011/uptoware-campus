<?php

namespace App\Models;

class Permission extends BaseModel
{
    protected static bool $tenantScoped = false;

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permission');
    }
}
