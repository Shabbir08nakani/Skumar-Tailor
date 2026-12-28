<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->withHeader('Referer', 'http://127.0.0.1:5173')
            ->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function admin(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_super_admin_creates_a_role_and_assigns_it(): void
    {
        $this->actingAs($this->admin('Super Admin'));

        $this->postJson('/api/v1/roles', ['name' => 'Counter', 'permissions' => ['customers.view']])->assertCreated();

        $staff = $this->admin('Staff');
        $this->patchJson("/api/v1/admins/{$staff->id}", ['role' => 'Counter'])
            ->assertOk()
            ->assertJsonPath('data.permissions', ['customers.view']);
    }

    public function test_reserved_permissions_and_super_admin_role_are_protected(): void
    {
        $this->actingAs($this->admin('Super Admin'));

        $this->postJson('/api/v1/roles', ['name' => 'Sneaky', 'permissions' => ['admins.create']])->assertUnprocessable();

        $superRole = Role::findByName('Super Admin', 'web');
        $this->patchJson("/api/v1/roles/{$superRole->id}", ['permissions' => []])->assertForbidden();
    }

    public function test_staff_cannot_manage_roles(): void
    {
        $this->actingAs($this->admin('Staff'));

        $this->getJson('/api/v1/roles')->assertForbidden();
        $this->postJson('/api/v1/roles', ['name' => 'Mine', 'permissions' => []])->assertForbidden();
    }

    public function test_seeding_again_keeps_role_changes(): void
    {
        Role::findByName('Staff', 'web')->syncPermissions(['dashboard.view']);

        $this->seed(RolePermissionSeeder::class);

        $this->assertSame(['dashboard.view'], Role::findByName('Staff', 'web')->permissions->pluck('name')->all());
    }

    public function test_deactivated_admin_loses_access_at_once(): void
    {
        $staff = $this->admin('Staff');
        $this->actingAs($staff)->getJson('/api/v1/customers')->assertOk();

        $staff->update(['is_active' => false]);

        $this->getJson('/api/v1/customers')->assertUnauthorized();
    }
}
