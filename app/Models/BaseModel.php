<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    use BelongsToCollege;

    protected static bool $tenantScoped = true;

    protected $guarded = ['id'];
}
