<?php

namespace App\Models;

class PtmSchedule extends BaseModel
{
    public function classSection()
    {
        return $this->belongsTo(ClassSection::class);
    }
}
