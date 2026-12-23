<?php

namespace App\Services;

use App\Http\Requests\Patient\UpdatePatientProfileRequest;
use App\Models\Patient;
use App\Repositories\PatientRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientService
{
    public function __construct(
        private PatientRepository $patientRepository,
        private UserRepository $userRepository,
    ) {}

    /**
     * Menampilkan profil lengkap pasien yang sedang login beserta status kelengkapannya.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $patient = $this->patientRepository->findForUser($user);
        $completeness = $user->getProfileCompleteness();

        return response()->json([
            'status' => 'success',
            'message' => 'Profil pasien berhasil dimuat',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'role' => $user->role,
                ],
                'patient_profile' => $patient,
                'profile_completeness' => $completeness,
            ],
        ], 200);
    }

    /**
     * Memperbarui / melengkapi data profil pasien (biodata, medis dasar, kontak darurat).
     */
    public function updateProfile(UpdatePatientProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        // 1. Update data akun dasar (users)
        $userUpdates = $request->only(['name', 'phone', 'address']);
        if (! empty($userUpdates)) {
            $this->userRepository->update($user, $userUpdates);
        }

        // 2. Update atau create data profil medis & demografi (patients)
        $patientFields = $request->only([
            'nik',
            'bpjs_number',
            'place_of_birth',
            'date_of_birth',
            'gender',
            'blood_type',
            'rhesus',
            'marital_status',
            'occupation',
            'allergies',
            'chronic_diseases',
            'emergency_contact_name',
            'emergency_contact_phone',
            'emergency_contact_relation',
        ]);

        $patient = $this->patientRepository->query()->where('user_id', $user->_id)->first();
        if ($patient) {
            $this->patientRepository->update($patient, $patientFields);
        } else {
            $patientFields['user_id'] = $user->_id;
            $patient = $this->patientRepository->query()->create($patientFields);
        }

        // 3. Hitung ulang kelengkapan data
        $completeness = $this->userRepository->refresh($user)->getProfileCompleteness();

        return response()->json([
            'status' => 'success',
            'message' => 'Profil pasien berhasil diperbarui',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'role' => $user->role,
                ],
                'patient_profile' => $this->patientRepository->refresh($patient),
                'profile_completeness' => $completeness,
            ],
        ], 200);
    }

    public function showByStaff(string $id): JsonResponse
    {
        $user = $this->userRepository->find($id);

        if (! $user) {
            $patientRecord = Patient::find($id);
            if ($patientRecord) {
                $user = $patientRecord->user;
            }
        }

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pasien tidak ditemukan',
            ], 404);
        }

        $patient = $this->patientRepository->findForUser($user);

        return response()->json([
            'status' => 'success',
            'message' => 'Profil pasien berhasil dimuat',
            'data' => [
                'user' => [
                    'id' => (string) $user->_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'role' => $user->role,
                ],
                'patient_profile' => $patient,
                'profile_completeness' => $user->getProfileCompleteness(),
            ],
        ], 200);
    }
}
