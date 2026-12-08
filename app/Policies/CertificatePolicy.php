<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\User;
use App\Support\TenantContext;

class CertificatePolicy
{
    public function view(User $user, Certificate $certificate): bool
    {
        $activeCollegeId = app(TenantContext::class)->getCollegeId();
        $recordCollegeId = $certificate->college_id ?? $certificate->student?->college_id;

        if ($activeCollegeId !== null && $recordCollegeId !== null && (int) $recordCollegeId !== (int) $activeCollegeId) {
            return false;
        }

        if ($user->hasRole('super_admin', 'institution_admin', 'staff')) {
            return $user->isPlatformAdmin() || (int) $user->college_id === (int) $recordCollegeId;
        }

        if ($user->hasRole('student')) {
            return (int) $certificate->student?->user_id === (int) $user->id;
        }

        if ($user->hasRole('parent')) {
            return $user->guardianLinks()->where('student_id', $certificate->student_id)->exists();
        }

        return false;
    }
}
