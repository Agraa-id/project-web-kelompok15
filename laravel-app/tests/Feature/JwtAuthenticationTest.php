<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JwtAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'jwt.secret' => bin2hex(random_bytes(32)),
            'jwt.issuer' => config('app.url'),
        ]);
    }

    public function test_login_returns_bearer_token_for_valid_credentials(): void
    {
        $user = $this->createUser();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])
            ->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in'])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 3600);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $user = $this->createUser();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Email atau password salah.');
    }

    public function test_program_api_rejects_missing_and_invalid_tokens(): void
    {
        $this->getJson('/api/programs')->assertUnauthorized();

        $this->withToken('invalid-token')
            ->getJson('/api/programs')
            ->assertUnauthorized();
    }

    public function test_valid_token_can_access_program_api(): void
    {
        $user = $this->createUser();
        $program = Program::create([
            'nama' => 'Servis berkala',
            'deskripsi' => 'Periksa motor setiap bulan.',
        ]);

        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertOk();

        $this->withToken($login->json('access_token'))
            ->getJson('/api/programs')
            ->assertOk()
            ->assertJsonPath('data.0.id', $program->id);
    }

    public function test_program_api_rejects_expired_token(): void
    {
        $user = $this->createUser();
        $now = time();
        $expiredToken = JWT::encode([
            'iss' => config('jwt.issuer'),
            'sub' => (string) $user->id,
            'iat' => $now - 7200,
            'exp' => $now - 3600,
            'jti' => 'expired-token',
        ], config('jwt.secret'), 'HS256');

        $this->withToken($expiredToken)
            ->getJson('/api/programs')
            ->assertUnauthorized();
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'MotoCare User',
            'email' => 'owner@example.test',
            'password' => 'correct-password',
        ]);
    }
}
