<?php

namespace App\Support;

use App\Models\College;

class Terminology
{
    public static function forCollege(?College $college): array
    {
        $isSchool = $college?->isSchool() ?? false;

        if ($isSchool) {
            return [
                'is_school' => true,
                'institution_type' => 'school',
                'department' => 'Wing',
                'departments' => 'Wings',
                'course' => 'Class',
                'courses' => 'Classes',
                'semester' => 'Term',
                'faculty' => 'Teacher',
                'reg_no' => 'Admission No.',
                'marksheet' => 'Report Card',
                'campus' => 'School',
            ];
        }

        return [
            'is_school' => false,
            'institution_type' => 'college',
            'department' => 'Department',
            'departments' => 'Departments',
            'course' => 'Course',
            'courses' => 'Courses',
            'semester' => 'Semester',
            'faculty' => 'Faculty',
            'reg_no' => 'Registration No.',
            'marksheet' => 'Transcript / Marksheet',
            'campus' => 'Campus',
        ];
    }
}
