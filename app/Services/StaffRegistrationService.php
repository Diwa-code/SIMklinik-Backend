<?php

namespace App\Services;

use App\Http\Requests\Staff\RegisterStaffRequest;
use App\Repositories\DoctorRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class StaffRegistrationService
{
    public function __construct(
        private DoctorRepository $doctorRepository,
        private UserRepository $userRepository,
    ) {}

    /**
     * Mendaftarkan akun staf klinis baru (Dokter atau Apoteker)
     * Hanya dapat diakses oleh Admin berotentikasi (auth:api + role:admin).
     */
    public function store(RegisterStaffRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            // 1. Buat user dasar
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
            ];

            $user = $this->userRepository->query()->create($userData);

            $doctorProfile = null;
            // 2. Jika role adalah dokter, otomatis buat profil dokter di koleksi 'doctors'
            if ($validated['role'] === 'doctor') {
                $doctorProfile = $this->doctorRepository->query()->create([
                    'user_id' => (string) $user->_id,
                    'str_number' => $validated['str_number'],
                    'sip_number' => $validated['sip_number'],
                    'specialization' => $validated['specialization'],
                    'consultation_fee' => isset($validated['consultation_fee']) ? (float) $validated['consultation_fee'] : 50000,
                    'gender' => $validated['gender'] ?? null,
                    'is_active' => true,
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Akun staf '.($validated['role'] === 'doctor' ? 'Dokter' : 'Apoteker').' berhasil didaftarkan.',
                'data' => [
                    'user' => [
                        'id' => (string) $user->_id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'phone' => $user->phone,
                    ],
                    'doctor_profile' => $doctorProfile,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mendaftarkan staf: '.$e->getMessage(),
            ], 500);
        }
    }
}
