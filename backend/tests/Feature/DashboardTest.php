<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Group;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function staff(): User
    {
        $staff = User::factory()->create();
        $staff->assignRole('Staff');

        return $staff;
    }

    public function test_dashboard_endpoints_require_authentication_and_dashboard_permission(): void
    {
        $this->getJson('/api/v1/dashboard/summary')->assertUnauthorized();

        $roleWithoutDashboardPermission = Role::create([
            'name' => 'No Dashboard',
            'guard_name' => 'web',
        ]);
        $staff = $this->staff();

        $staff->syncRoles([$roleWithoutDashboardPermission]);
        $this->actingAs($staff)
            ->getJson('/api/v1/dashboard/summary')
            ->assertForbidden();

        $staff->syncRoles(['Staff']);
        $this->actingAs($staff)
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk();
    }

    public function test_an_empty_shop_shows_zero_totals(): void
    {
        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.customers.value', 0)
            ->assertJsonPath('data.orders.value', 0)
            ->assertJsonPath('data.items_sold.value', 0)
            ->assertJsonPath('data.available_stock.value', '0');
    }

    public function test_summary_uses_real_customer_and_group_rows(): void
    {
        Customer::factory()->count(2)->create();
        Group::factory()->create();

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.customers.value', 2)
            ->assertJsonPath('data.groups.value', 1);

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/recent-customers')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonCount(2, 'data.records');
    }

    public function test_low_stock_includes_items_at_threshold_and_excludes_inactive_or_above_threshold(): void
    {
        $category = InventoryCategory::create(['name' => 'Cloth']);
        $item = fn (string $name, int $quantity, bool $active = true) => InventoryItem::create([
            'name' => $name, 'category_id' => $category->id, 'unit' => 'metre', 'minimum_stock' => 5,
        ])->forceFill(['available_quantity' => $quantity, 'is_active' => $active])->save();

        $item('At threshold', 5);
        $item('Above threshold', 6);
        $item('Inactive', 1, false);

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/low-stock')
            ->assertOk()
            ->assertJsonCount(1, 'data.records')
            ->assertJsonPath('data.records.0.name', 'At threshold');

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/summary')
            ->assertJsonPath('data.available_stock.value', '11 metre');
    }
}
