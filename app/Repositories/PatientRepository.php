<?php

namespace App\Repositories;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PatientRepository
{
    public function findForUser(User $user): ?Patient
    {
        return $user->patientProfile()->first();
    }

    public function query(): Builder
    {
        return Patient::query();
    }

    public function update(Patient $patient, array $attributes): bool
    {
        return $patient->update($attributes);
    }

    public function refresh(Patient $patient): ?Patient
    {
        return $patient->fresh();
    }
}
