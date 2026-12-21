<?php

namespace App\Services;

use App\Http\Requests\Doctor\DoctorRegistrationRequest;
use App\Repositories\DoctorRepository;
use App\Repositories\UserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DoctorService
{
    public function __construct(
        private DoctorRepository $doctorRepository,
        private UserRepository $userRepository,
    ) {}

    /**
     * Pendaftaran Dokter Baru (Dilindungi Secret Key Manajemen Klinik)
     */
    public function store(Request $request)
    {
        // 1. Validasi Header Secret Key agar tidak sembarang orang bisa mendaftar
        $secretKey = $request->header('X-Register-Secret');
        $expectedSecret = config('app.doctor_register_secret');
        if (
            ! is_string($expectedSecret)
            || $expectedSecret === ''
            || ! is_string($secretKey)
            || ! hash_equals($expectedSecret, $secretKey)
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Anda tidak memiliki hak akses untuk mendaftarkan dokter.',
            ], 403);
        }

        // 2. Validasi input data kredensial & legalitas medis
        $request->validate(DoctorRegistrationRequest::rulesForDeferredValidation());

        try {
            // 3. Buat akun dasar di koleksi 'users' dengan role 'doctor'
            $user = $this->userRepository->query()->create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'doctor',
            ]);

            // 4. Buat profil spesifik di koleksi 'doctors' yang terhubung via user_id
            $doctor = $this->doctorRepository->query()->create([
                'user_id' => $user->_id,
                'str_number' => $request->str_number,
                'sip_number' => $request->sip_number,
                'specialization' => $request->specialization,
                'consultation_fee' => $request->filled('consultation_fee') ? (float) $request->consultation_fee : 50000,
                'gender' => $request->gender ?? null,
                'is_active' => true,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Data dokter dan legalitas praktiknya berhasil didaftarkan.',
                'data' => [
                    'user' => $user,
                    'doctor_profile' => $doctor,
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mendaftarkan dokter: '.$e->getMessage(),
            ], 500);
        }
    }
}
