<?php

namespace App\Policies;

use App\Models\Payroll;
use App\Models\User;
use App\Support\TenantContext;

class PayrollPolicy
{
    public function view(User $user, Payroll $payroll): bool
    {
        $activeCollegeId = app(TenantContext::class)->getCollegeId();
        $recordCollegeId = $payroll->college_id ?? $payroll->employee?->college_id;

        if ($activeCollegeId !== null && $recordCollegeId !== null && (int) $recordCollegeId !== (int) $activeCollegeId) {
            return false;
        }

        if ($user->hasRole('super_admin', 'institution_admin', 'accountant')) {
            return $user->isPlatformAdmin() || (int) $user->college_id === (int) $recordCollegeId;
        }

        return (int) $payroll->employee?->user_id === (int) $user->id;
    }
}
