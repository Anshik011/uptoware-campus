<?php

namespace App\Models;

class Campus extends BaseModel
{
    protected static bool $tenantScoped = false;

    public function colleges()
    {
        return $this->hasMany(College::class);
    }
}
