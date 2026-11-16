<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\JWT;
use Tests\TestCase;

class JwtAuthenticationTest extends TestCase
{
    public function test_login_issues_a_jwt_that_authenticates_protected_routes(): void
    {
        $user = User::create([
            'name' => 'JWT Patient',
            'email' => 'jwt.patient.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'phone' => '081234567890',
            'address' => 'Alamat test',
            'role' => 'patient',
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 3600)
            ->assertJsonPath('user.id', (string) $user->_id);

        $token = $loginResponse->json('token');

        $this->assertIsString($token);
        $this->assertCount(3, explode('.', $token));
        $this->withToken($token)
            ->getJson('/api/patient/profile')
            ->assertOk()
            ->assertJsonPath('data.user.id', (string) $user->_id);
    }

    public function test_register_issues_a_jwt_for_the_new_patient(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Registered JWT Patient',
            'email' => 'jwt.register.'.uniqid().'@test.com',
            'password' => 'password123',
            'phone' => '081234567890',
            'address' => 'Alamat test',
        ]);

        $response->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 3600)
            ->assertJsonPath('user.role', 'patient');

        $this->withToken($response->json('token'))
            ->getJson('/api/patient/profile')
            ->assertOk();
    }

    public function test_protected_route_returns_401_without_a_token(): void
    {
        $this->getJson('/api/patient/profile')
            ->assertUnauthorized();
    }

    public function test_protected_route_returns_401_for_an_invalid_token(): void
    {
        $this->withToken('not.a.valid.jwt')
            ->getJson('/api/patient/profile')
            ->assertUnauthorized();
    }

    public function test_refresh_returns_401_for_an_invalid_token(): void
    {
        $this->withToken('not.a.valid.jwt')
            ->postJson('/api/refresh')
            ->assertUnauthorized();
    }

    public function test_refresh_revokes_the_previous_token_before_it_expires(): void
    {
        $token = $this->loginUser($this->createPatientUser());

        $response = $this->withToken($token)
            ->postJson('/api/refresh');

        $response->assertOk();
        $refreshedToken = $response->json('token');

        $this->resetJwtState();
        $this->withToken($token)
            ->getJson('/api/patient/profile')
            ->assertUnauthorized();

        $this->resetJwtState();
        $this->withToken($refreshedToken)
            ->getJson('/api/patient/profile')
            ->assertOk();
    }

    public function test_refresh_rotates_an_expired_access_token_while_session_is_active(): void
    {
        $user = $this->createPatientUser();
        $token = $this->loginUser($user);

        $this->travel(61)->minutes();

        $response = $this->withToken($token)
            ->postJson('/api/refresh');

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 3600);

        $refreshedToken = $response->json('token');
        $this->assertIsString($refreshedToken);
        $this->assertNotSame($token, $refreshedToken);

        $this->resetJwtState();
        $this->withToken($token)
            ->getJson('/api/patient/profile')
            ->assertUnauthorized();

        $this->resetJwtState();
        $this->withToken($refreshedToken)
            ->getJson('/api/patient/profile')
            ->assertOk();
    }

    public function test_refresh_returns_401_after_the_session_is_idle_too_long(): void
    {
        $token = $this->loginUser($this->createPatientUser());

        $this->travel(8)->days();

        $this->withToken($token)
            ->postJson('/api/refresh')
            ->assertUnauthorized();
    }

    public function test_refresh_returns_401_after_the_absolute_session_lifetime(): void
    {
        config([
            'jwt.refresh_ttl' => 43200,
            'jwt.session_max_lifetime' => 10,
        ]);

        $token = $this->loginUser($this->createPatientUser());

        $this->travel(11)->minutes();

        $this->withToken($token)
            ->postJson('/api/refresh')
            ->assertUnauthorized();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $token = $this->loginUser($this->createPatientUser());

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');

        $this->resetJwtState();
        $this->withToken($token)
            ->getJson('/api/patient/profile')
            ->assertUnauthorized();
    }

    private function createPatientUser(): User
    {
        return User::create([
            'name' => 'JWT Patient',
            'email' => 'jwt.patient.'.uniqid().'@test.com',
            'password' => Hash::make('password123'),
            'phone' => '081234567890',
            'address' => 'Alamat test',
            'role' => 'patient',
        ]);
    }

    private function loginUser(User $user): string
    {
        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertOk();

        $this->resetJwtState();

        return $response->json('token');
    }

    private function resetJwtState(): void
    {
        Auth::forgetGuards();
        app(JWT::class)->unsetToken();
    }
}
