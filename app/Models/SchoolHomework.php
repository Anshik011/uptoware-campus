<?php

namespace App\Models;

class SchoolHomework extends BaseModel
{
    protected $table = 'school_homeworks';
    public function classSection()
    {
        return $this->belongsTo(ClassSection::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function faculty()
    {
        return $this->belongsTo(Employee::class, 'faculty_id');
    }
}
