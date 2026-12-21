<?php

namespace App\Repositories;

use App\Models\MedicalRecord;
use Illuminate\Database\Eloquent\Builder;

class MedicalRecordRepository
{
    public function query(): Builder
    {
        return MedicalRecord::query();
    }
}
