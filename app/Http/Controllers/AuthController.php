<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;

class AuthController extends Controller
{
    public function login(LoginRequest $request, AuthService $authService): JsonResponse
    {
        $authentication = $authService->login($request->validated());

        if ($authentication === null) {
            return response()->json(['message' => 'Email atau Password salah'], 401);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Login Berhasil',
            ...$authentication,
        ]);
    }

    public function refresh(AuthService $authService): JsonResponse
    {
        try {
            $token = $authService->refresh();
        } catch (JWTException) {
            return response()->json([
                'message' => 'Token tidak valid atau sesi telah berakhir. Silakan login kembali.',
            ], 401);
        }

        if ($token === null) {
            return response()->json([
                'message' => 'Sesi telah berakhir. Silakan login kembali.',
            ], 401);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Token berhasil diperbarui.',
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $authService->tokenLifetimeInSeconds(),
        ]);
    }

    public function logout(AuthService $authService): JsonResponse
    {
        $authService->logout();

        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil.',
        ]);
    }

    public function register(RegisterRequest $request, AuthService $authService): JsonResponse
    {
        $registration = $authService->register($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Registrasi '.$registration['user']['role'].' berhasil',
            ...$registration,
        ], 201);
    }
}
