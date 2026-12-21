<?php

namespace App\Repositories;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;

class AuthRepository
{
    public function findUserByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function createUser(array $attributes): User
    {
        return User::create($attributes);
    }

    public function findProfileFor(User $user): Patient|Doctor|null
    {
        return match ($user->role) {
            'patient' => $user->patientProfile()->first(),
            'doctor' => $user->doctorProfile()->first(),
            default => null,
        };
    }

    public function createPatientProfile(User $user, array $attributes): Patient
    {
        return Patient::create([
            'user_id' => $user->_id,
            'nik' => $attributes['nik'] ?? null,
            'bpjs_number' => $attributes['bpjs_number'] ?? null,
            'place_of_birth' => $attributes['place_of_birth'] ?? null,
            'date_of_birth' => $attributes['date_of_birth'] ?? null,
            'gender' => $attributes['gender'] ?? null,
            'blood_type' => $attributes['blood_type'] ?? null,
            'rhesus' => $attributes['rhesus'] ?? null,
            'marital_status' => $attributes['marital_status'] ?? null,
            'occupation' => $attributes['occupation'] ?? null,
            'allergies' => $attributes['allergies'] ?? [],
            'chronic_diseases' => $attributes['chronic_diseases'] ?? [],
            'emergency_contact_name' => $attributes['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $attributes['emergency_contact_phone'] ?? null,
            'emergency_contact_relation' => $attributes['emergency_contact_relation'] ?? null,
        ]);
    }
}
