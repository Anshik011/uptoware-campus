<?php

namespace App\Models\Concerns;

use App\Models\College;
use App\Models\Scopes\TenantScope;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCollege
{
    public static function bootBelongsToCollege(): void
    {
        if (property_exists(static::class, 'tenantScoped') && static::$tenantScoped === false) {
            return;
        }

        static::addGlobalScope(new TenantScope());

        static::creating(function ($model): void {
            if (empty($model->college_id) && app()->bound(TenantContext::class)) {
                $collegeId = app(TenantContext::class)->getCollegeId();
                if ($collegeId !== null) {
                    $model->college_id = $collegeId;
                }
            }
        });
    }

    public function college()
    {
        return $this->belongsTo(College::class);
    }
}
