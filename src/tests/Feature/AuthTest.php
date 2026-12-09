<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_user_and_returns_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Pablo',
            'email' => 'pablo@example.com',
            'password' => 'Pablo2026/',
            'password_confirmation' => 'Pablo2026/',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'pablo@example.com')
            ->assertJsonStructure(['data', 'token']);

        $this->assertDatabaseHas('users', ['email' => 'pablo@example.com']);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'pablo@example.com']);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Pablo',
            'email' => 'pablo@example.com',
            'password' => 'Pablo2026/',
            'password_confirmation' => 'Pablo2026/',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_returns_token_with_valid_credentials(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data', 'token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'nose',
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Credenciales incorrectas.');
    }

    public function test_logout_deletes_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('authToken')->plainTextToken;

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $response = $this->withToken($token)->postJson('/api/auth/logout');

        $response->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
