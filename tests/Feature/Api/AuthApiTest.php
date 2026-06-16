<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function makeUser(string $password = 'secret123'): User
    {
        $user = User::create([
            'name' => 'Api User',
            'email' => 'api.user@test.local',
            'password' => $password,
        ]);
        $user->assignRole(UserRole::HrManager->value);

        return $user;
    }

    public function test_login_returns_a_token_for_valid_credentials(): void
    {
        $this->makeUser('secret123');

        $response = $this->postJson('/api/login', [
            'email' => 'api.user@test.local',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true, 'message' => 'Authenticated.'])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'user' => ['id', 'name', 'email', 'roles'],
                ],
            ]);

        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_login_rejects_bad_credentials_with_401(): void
    {
        $this->makeUser('secret123');

        $this->postJson('/api/login', [
            'email' => 'api.user@test.local',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertExactJson([
                'success' => false,
                'message' => 'Invalid credentials.',
            ]);
    }

    public function test_login_rejects_unknown_email_with_401(): void
    {
        $this->postJson('/api/login', [
            'email' => 'nobody@test.local',
            'password' => 'secret123',
        ])->assertUnauthorized()
            ->assertJson(['success' => false]);
    }

    public function test_login_validation_returns_422(): void
    {
        $this->postJson('/api/login', [
            'email' => 'not-an-email',
            // password missing
        ])->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
