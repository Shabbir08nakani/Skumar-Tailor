<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->withHeader('Referer', 'http://127.0.0.1:5173')
            ->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function superAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        return $admin;
    }

    public function test_super_admin_can_manage_staff(): void
    {
        $superAdmin = $this->superAdmin();

        $create = $this->actingAs($superAdmin)->postJson('/api/v1/admins', [
            'name' => 'Staff Admin',
            'email' => 'staff@example.com',
            'password' => 'StrongPassword1!',
            'password_confirmation' => 'StrongPassword1!',
            'role' => 'Staff',
            'is_active' => true,
        ]);

        $create->assertCreated();
        $staff = User::where('email', 'staff@example.com')->firstOrFail();

        $this->actingAs($superAdmin)->patchJson("/api/v1/admins/{$staff->id}", [
            'name' => 'Updated Staff',
        ])->assertOk()->assertJsonPath('data.name', 'Updated Staff');

        $this->actingAs($superAdmin)->postJson("/api/v1/admins/{$staff->id}/deactivate")
            ->assertOk()->assertJsonPath('data.is_active', false);

        $this->actingAs($superAdmin)->postJson("/api/v1/admins/{$staff->id}/activate")
            ->assertOk()->assertJsonPath('data.is_active', true);
    }

    public function test_staff_cannot_manage_admins(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('Staff');

        $this->actingAs($staff)->getJson('/api/v1/admins')->assertForbidden();
        $this->actingAs($staff)->postJson('/api/v1/admins', [
            'name' => 'Unauthorized',
            'email' => 'unauthorized@example.com',
            'password' => 'StrongPassword1!',
            'password_confirmation' => 'StrongPassword1!',
            'role' => 'Staff',
        ])->assertForbidden();
    }

    public function test_final_active_super_admin_cannot_be_deactivated_or_demoted(): void
    {
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)->postJson("/api/v1/admins/{$superAdmin->id}/deactivate")
            ->assertForbidden();

        $this->actingAs($superAdmin)->patchJson("/api/v1/admins/{$superAdmin->id}", [
            'role' => 'Staff',
        ])->assertUnprocessable();
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)->postJson("/api/v1/admins/{$superAdmin->id}/deactivate")
            ->assertForbidden();
    }
}
