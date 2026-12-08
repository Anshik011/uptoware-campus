<?php

namespace App\Models;

class Role extends BaseModel
{
    protected static bool $tenantScoped = false;

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
