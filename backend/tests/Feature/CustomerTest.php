<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return ['name' => 'Ravi Kumar', 'mobile_number' => '9876543210', 'address' => 'MG Road', ...$overrides];
    }

    public function test_staff_creates_a_customer_with_a_normalized_mobile_and_public_id(): void
    {
        $staff = $this->actingAsRole('Staff');

        $customer = $this->postJson('/api/v1/customers', $this->payload(['mobile_number' => '+91 98765-43210']))
            ->assertCreated()
            ->assertJsonPath('data.mobile_number', '9876543210')
            ->json('data');
        $this->assertSame(sprintf('CUS-%06d', $customer['id']), $customer['customer_id']);

        $this->assertDatabaseHas('customers', ['created_by' => $staff->id, 'updated_by' => $staff->id]);
    }

    public function test_invalid_mobile_numbers_are_rejected(): void
    {
        $this->actingAsRole('Staff');

        foreach (['12345', '1234567890', '98765432101', 'abcdefghij'] as $mobile) {
            $this->postJson('/api/v1/customers', $this->payload(['mobile_number' => $mobile]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('mobile_number');
        }
    }

    public function test_duplicate_mobile_is_a_conflict_on_create_and_update(): void
    {
        $this->actingAsRole('Staff');
        $first = Customer::factory()->create(['mobile_number' => '9876543210']);
        $second = Customer::factory()->create();

        $this->postJson('/api/v1/customers', $this->payload(['mobile_number' => '09876543210']))
            ->assertConflict()
            ->assertJsonPath('existing_customer.id', $first->id);

        $this->patchJson("/api/v1/customers/{$second->id}", ['mobile_number' => '9876543210'])->assertConflict();
    }

    public function test_a_number_cannot_be_shared_as_main_or_alternate(): void
    {
        $this->actingAsRole('Staff');
        $owner = Customer::factory()->create(['mobile_number' => '9000000011', 'alternate_mobile_number' => '9000000012']);
        $new = ['name' => 'Second', 'address' => 'Road'];

        foreach (['9000000011', '+91 90000 00012'] as $number) {
            $this->postJson('/api/v1/customers', [...$new, 'mobile_number' => $number])
                ->assertStatus(409)->assertJsonPath('existing_customer.id', $owner->id);
            $this->postJson('/api/v1/customers', [...$new, 'mobile_number' => '9000000013', 'alternate_mobile_number' => $number])
                ->assertStatus(409)->assertJsonValidationErrors('alternate_mobile_number');
        }

        $this->getJson('/api/v1/customers/lookup?mobile=9000000012')->assertJsonPath('data.id', $owner->id);
        $this->patchJson("/api/v1/customers/{$owner->id}", ['mobile_number' => '9000000011', 'name' => 'Renamed'])->assertOk();
        $this->assertSame(1, Customer::count());
    }

    public function test_lookup_and_search(): void
    {
        $this->actingAsRole('Staff');
        $customer = Customer::factory()->create(['name' => 'Anita', 'mobile_number' => '9000000001']);
        Customer::factory()->create(['name' => 'Bala', 'mobile_number' => '9000000002']);

        $this->getJson('/api/v1/customers/lookup?mobile=%2B919000000001')->assertJsonPath('data.id', $customer->id);
        $this->getJson('/api/v1/customers/lookup?mobile=9111111111')->assertOk()->assertJsonPath('data', null);

        foreach (['Anita', '9000000001', $customer->customer_id] as $term) {
            $this->getJson('/api/v1/customers?search='.$term)
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $customer->id);
        }

        $this->getJson('/api/v1/customers?search=%25')->assertJsonCount(0, 'data');
    }

    public function test_list_is_paginated_and_sorted(): void
    {
        $this->actingAsRole('Staff');
        Customer::factory()->count(6)->sequence(fn ($s) => ['name' => 'Name '.$s->index])->create();

        $this->getJson('/api/v1/customers?per_page=5&sort=name&direction=desc')
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.name', 'Name 5')
            ->assertJsonPath('meta.total', 6);
    }

    public function test_delete_deactivates_and_reactivate_keeps_the_same_customer(): void
    {
        $admin = $this->actingAsRole('Super Admin');
        $customer = Customer::factory()->create();

        $this->deleteJson("/api/v1/customers/{$customer->id}")->assertOk()->assertJsonPath('data.is_active', false);
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'deactivated_by' => $admin->id]);
        $this->patchJson("/api/v1/customers/{$customer->id}", ['name' => 'New'])->assertConflict();

        $this->postJson("/api/v1/customers/{$customer->id}/reactivate")
            ->assertOk()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.customer_id', $customer->customer_id);
    }

    public function test_access_follows_permissions(): void
    {
        $customer = Customer::factory()->create();

        $this->getJson('/api/v1/customers')->assertUnauthorized();

        $this->actingAsRole('Staff');
        $this->deleteJson("/api/v1/customers/{$customer->id}")->assertForbidden();

        Role::create(['name' => 'Viewer', 'guard_name' => 'web'])->givePermissionTo('customers.view');
        $this->actingAsRole('Viewer');
        $this->getJson('/api/v1/customers')->assertOk();
        $this->postJson('/api/v1/customers', $this->payload())->assertForbidden();
        $this->patchJson("/api/v1/customers/{$customer->id}", ['name' => 'X'])->assertForbidden();
    }

    public function test_recent_customers_are_hidden_without_permission(): void
    {
        Customer::factory()->create();
        Role::create(['name' => 'Dashboard only', 'guard_name' => 'web'])->givePermissionTo('dashboard.view');
        $this->actingAsRole('Dashboard only');

        $this->getJson('/api/v1/dashboard/recent-customers')->assertJsonPath('data.records', []);
    }
}
