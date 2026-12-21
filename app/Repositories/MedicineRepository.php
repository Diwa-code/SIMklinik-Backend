<?php

namespace App\Repositories;

use App\Models\Medicine;
use Illuminate\Database\Eloquent\Builder;

class MedicineRepository
{
    public function query(): Builder
    {
        return Medicine::query();
    }
}
