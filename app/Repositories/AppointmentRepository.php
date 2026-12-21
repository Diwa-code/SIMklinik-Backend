<?php

namespace App\Repositories;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Builder;

class AppointmentRepository
{
    public function query(): Builder
    {
        return Appointment::query();
    }
}
