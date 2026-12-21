<?php

namespace App\Repositories;

use App\Models\Doctor;
use Illuminate\Database\Eloquent\Builder;

class DoctorRepository
{
    public function query(): Builder
    {
        return Doctor::query();
    }
}
