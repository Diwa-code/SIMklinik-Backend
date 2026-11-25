<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffRegistrationController extends Controller
{
    /**
     * Mendaftarkan akun staf klinis baru (Dokter atau Apoteker)
     * Hanya dapat diakses oleh Admin berotentikasi (auth:api + role:admin).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role' => 'required|string|in:doctor,pharmacist',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:mongodb.users,email',
            'password' => 'required|string|min:6',
            'phone' => 'sometimes|nullable|string',
            'address' => 'sometimes|nullable|string',

            // Atribut spesifik dokter
            'str_number' => 'required_if:role,doctor|nullable|string|unique:mongodb.doctors,str_number',
            'sip_number' => 'required_if:role,doctor|nullable|string|unique:mongodb.doctors,sip_number',
            'specialization' => 'required_if:role,doctor|nullable|string',
            'consultation_fee' => 'sometimes|nullable|numeric|min:0',
            'gender' => 'sometimes|nullable|string|in:L,P',
        ]);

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

            $user = User::create($userData);

            $doctorProfile = null;
            // 2. Jika role adalah dokter, otomatis buat profil dokter di koleksi 'doctors'
            if ($validated['role'] === 'doctor') {
                $doctorProfile = Doctor::create([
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
