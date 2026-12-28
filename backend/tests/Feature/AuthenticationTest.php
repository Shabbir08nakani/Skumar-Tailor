<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Sessions are only started for requests coming from the frontend.
        $this->withHeader('Referer', 'http://127.0.0.1:5173/');
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_login_and_read_current_admin(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk()->assertJsonPath('admin.email', $admin->email);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $admin->email);
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $admin = User::factory()->create(['is_active' => false]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertUnprocessable();
    }

    public function test_admin_can_logout(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Staff');

        $this->actingAs($admin)->postJson('/api/v1/auth/logout')
            ->assertOk();
    }

    public function test_no_public_registration_route_exists(): void
    {
        $this->postJson('/api/v1/register')->assertNotFound();
    }

    public function test_initial_super_admin_command_refuses_duplicate(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->artisan('admin:create-super-admin', [
            '--name' => 'Another Admin',
            '--email' => 'another@example.com',
        ])->assertExitCode(1);
    }
}
