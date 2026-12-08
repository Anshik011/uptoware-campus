<?php

namespace App\Models\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! app()->bound(TenantContext::class)) {
            return;
        }

        $context = app(TenantContext::class);
        if ($context->isBypassed()) {
            return;
        }

        $collegeId = $context->getCollegeId();
        if ($collegeId !== null) {
            $builder->where($model->qualifyColumn('college_id'), $collegeId);
        }
    }
}
