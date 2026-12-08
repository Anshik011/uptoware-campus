<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use App\Support\TenantContext;

class StudentPolicy
{
    public function view(User $user, Student $student): bool
    {
        $activeCollegeId = app(TenantContext::class)->getCollegeId();
        if ($activeCollegeId !== null && (int) $student->college_id !== (int) $activeCollegeId) {
            return false;
        }

        if ($user->hasRole('super_admin', 'institution_admin', 'faculty', 'staff', 'accountant', 'librarian')) {
            return $user->isPlatformAdmin() || (int) $user->college_id === (int) $student->college_id;
        }

        if ($user->hasRole('student')) {
            return (int) $student->user_id === (int) $user->id;
        }

        if ($user->hasRole('parent')) {
            return $user->guardianLinks()->where('student_id', $student->id)->exists();
        }

        return false;
    }

    public function viewDocument(User $user, Student $student): bool
    {
        return $this->view($user, $student);
    }
}
