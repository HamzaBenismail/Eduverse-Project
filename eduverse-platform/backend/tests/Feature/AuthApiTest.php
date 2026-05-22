<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_register()
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Student One',
            'email' => 'student@example.com',
            'password' => 'password123',
            'role' => 'student',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'student@example.com')
            ->assertJsonPath('user.role', 'student')
            ->assertJsonStructure(['token']);
    }

    public function test_public_registration_rejects_admin_role()
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Admin Attempt',
            'email' => 'admin-attempt@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertUnprocessable();
    }

    public function test_user_can_login_and_fetch_profile()
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $token = $login->assertOk()->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_user_can_logout()
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/auth/logout')->assertOk();
    }
}
