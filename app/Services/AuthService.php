<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\AuthRepository;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\JWTGuard;

class AuthService
{
    public function __construct(private AuthRepository $authRepository) {}

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array<string, mixed>|null
     */
    public function login(array $credentials): ?array
    {
        $user = $this->authRepository->findUserByEmail($credentials['email']);

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return null;
        }

        $profile = $this->authRepository->findProfileFor($user);
        $profileCompleteness = $user->role === 'patient'
            ? $user->getProfileCompleteness()
            : null;

        return [
            ...$this->issueToken($user),
            'profile_data' => $profile,
            'profile_completeness' => $profileCompleteness,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function register(array $data): array
    {
        $user = $this->authRepository->createUser([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'],
            'address' => $data['address'],
            'role' => 'patient',
        ]);

        $patientProfile = $this->authRepository->createPatientProfile($user, $data);
        $profileCompleteness = $user->getProfileCompleteness();

        return [
            ...$this->issueToken($user),
            'profile_data' => $patientProfile,
            'profile_completeness' => $profileCompleteness,
        ];
    }

    public function refresh(): ?string
    {
        $jwtGuard = $this->jwtGuard();
        $token = $jwtGuard->refresh();
        $jwtGuard->setToken($token);

        $sessionStartedAt = $jwtGuard->getPayload()->get('session_started_at');
        $sessionMaxLifetime = (int) config('jwt.session_max_lifetime');

        if (
            ! is_numeric($sessionStartedAt)
            || now()->timestamp >= (int) $sessionStartedAt + ($sessionMaxLifetime * 60)
        ) {
            $jwtGuard->logout();

            return null;
        }

        return $token;
    }

    public function logout(): void
    {
        $this->jwtGuard()->logout();
    }

    public function tokenLifetimeInSeconds(): int
    {
        return $this->jwtGuard()->factory()->getTTL() * 60;
    }

    /**
     * @return array<string, mixed>
     */
    private function issueToken(User $user): array
    {
        $jwtGuard = $this->jwtGuard();

        return [
            'token' => $jwtGuard->login($user),
            'token_type' => 'Bearer',
            'expires_in' => $jwtGuard->factory()->getTTL() * 60,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ];
    }

    private function jwtGuard(): JWTGuard
    {
        /** @var JWTGuard $jwtGuard */
        $jwtGuard = auth('api');

        return $jwtGuard;
    }
}
