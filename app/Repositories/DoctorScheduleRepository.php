<?php

namespace App\Repositories;

use App\Models\DoctorSchedule;
use Illuminate\Database\Eloquent\Builder;

class DoctorScheduleRepository
{
    public function query(): Builder
    {
        return DoctorSchedule::query();
    }
}
