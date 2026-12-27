<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    public function test_missing_module_metrics_are_explicitly_unavailable(): void
    {
        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.customers.available', false)
            ->assertJsonPath('data.customers.value', null)
            ->assertJsonPath('data.orders.available', false)
            ->assertJsonPath('data.available_stock.available', false);

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/recent-customers')
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.records', []);
    }

    public function test_summary_uses_real_customer_group_order_and_jodi_rows(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('mobile_number')->nullable();
            $table->timestamps();
        });
        Schema::create('groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('jodi_quantity');
        });

        DB::table('customers')->insert([
            ['name' => 'Customer One', 'mobile_number' => '111', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Customer Two', 'mobile_number' => '222', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('groups')->insert([['name' => 'Group One']]);
        DB::table('orders')->insert([
            ['jodi_quantity' => 3],
            ['jodi_quantity' => 2],
        ]);

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.customers.value', 2)
            ->assertJsonPath('data.groups.value', 1)
            ->assertJsonPath('data.orders.value', 2)
            ->assertJsonPath('data.jodi_sold.value', 5);

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/recent-customers')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonCount(2, 'data.records');

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/recent-orders')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonCount(2, 'data.records');
    }

    public function test_order_metrics_are_withheld_when_cancellation_status_rules_are_present_but_unresolved(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('jodi_quantity');
            $table->string('status');
        });

        DB::table('orders')->insert([
            ['jodi_quantity' => 3, 'status' => 'cancelled'],
        ]);

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.orders.available', false)
            ->assertJsonPath('data.jodi_sold.available', false);
    }

    public function test_low_stock_includes_items_at_threshold_and_excludes_inactive_or_above_threshold(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->decimal('available_quantity', 12, 3);
            $table->decimal('minimum_stock', 12, 3);
            $table->string('status');
        });

        DB::table('inventory_items')->insert([
            ['name' => 'At threshold', 'available_quantity' => 5, 'minimum_stock' => 5, 'status' => 'active'],
            ['name' => 'Above threshold', 'available_quantity' => 6, 'minimum_stock' => 5, 'status' => 'active'],
            ['name' => 'Inactive', 'available_quantity' => 1, 'minimum_stock' => 5, 'status' => 'inactive'],
        ]);

        $this->actingAs($this->staff())
            ->getJson('/api/v1/dashboard/low-stock')
            ->assertOk()
            ->assertJsonPath('data.available', true)
            ->assertJsonCount(1, 'data.records')
            ->assertJsonPath('data.records.0.name', 'At threshold');
    }
}
