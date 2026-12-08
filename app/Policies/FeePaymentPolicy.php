<?php

namespace App\Policies;

use App\Models\FeePayment;
use App\Models\User;
use App\Support\TenantContext;

class FeePaymentPolicy
{
    public function view(User $user, FeePayment $payment): bool
    {
        $activeCollegeId = app(TenantContext::class)->getCollegeId();
        $recordCollegeId = $payment->college_id ?? $payment->student?->college_id;

        if ($activeCollegeId !== null && $recordCollegeId !== null && (int) $recordCollegeId !== (int) $activeCollegeId) {
            return false;
        }

        if ($user->hasRole('super_admin', 'institution_admin', 'accountant')) {
            return $user->isPlatformAdmin() || (int) $user->college_id === (int) $recordCollegeId;
        }

        if ($user->hasRole('student')) {
            return (int) $payment->student?->user_id === (int) $user->id;
        }

        if ($user->hasRole('parent')) {
            return $user->guardianLinks()->where('student_id', $payment->student_id)->exists();
        }

        return false;
    }
}
