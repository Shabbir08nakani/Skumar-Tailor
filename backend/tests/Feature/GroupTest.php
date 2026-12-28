<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Group;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class GroupTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    public function test_a_group_gets_a_public_id_and_a_unique_uppercase_code(): void
    {
        $this->actingAsRole('Super Admin');

        $group = $this->postJson('/api/v1/groups', ['name' => 'City School', 'code' => ' cs-01 ', 'contact_number' => '+91 98765 43210'])
            ->assertCreated()
            ->assertJsonPath('data.code', 'CS-01')
            ->assertJsonPath('data.contact_number', '9876543210')
            ->assertJsonPath('data.customers_count', 0)
            ->json('data');
        $this->assertSame(sprintf('GRP-%06d', $group['id']), $group['group_id']);

        $this->postJson('/api/v1/groups', ['name' => 'Other', 'code' => 'cs-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->patchJson("/api/v1/groups/{$group['id']}", ['name' => 'City High School', 'code' => 'CS-01'])->assertOk();
    }

    public function test_staff_cannot_create_or_deactivate_groups_by_default(): void
    {
        $group = Group::factory()->create();
        $this->actingAsRole('Staff');

        $this->getJson('/api/v1/groups')->assertOk();
        $this->postJson('/api/v1/groups', ['name' => 'X', 'code' => 'X1'])->assertForbidden();
        $this->deleteJson("/api/v1/groups/{$group->id}")->assertForbidden();
    }

    public function test_a_customer_can_belong_to_several_groups_but_only_once_each(): void
    {
        $this->actingAsRole('Staff');
        $customer = Customer::factory()->create();
        [$first, $second] = Group::factory()->count(2)->create();

        foreach ([$first, $second] as $group) {
            $this->postJson("/api/v1/groups/{$group->id}/customers", ['customer_id' => $customer->id])->assertCreated();
        }

        $this->postJson("/api/v1/groups/{$first->id}/customers", ['customer_id' => $customer->id])->assertStatus(409);
        $this->assertDatabaseCount('customer_group', 2);
        $this->getJson("/api/v1/customers/{$customer->id}")->assertOk()->assertJsonCount(2, 'data.groups');

        $this->deleteJson("/api/v1/groups/{$first->id}/customers/{$customer->id}")->assertNoContent();
        $this->deleteJson("/api/v1/groups/{$first->id}/customers/{$customer->id}")->assertNotFound();
        $this->assertDatabaseCount('customer_group', 1);
        $this->assertModelExists($customer);
    }

    public function test_member_list_is_scoped_searchable_and_sortable(): void
    {
        $this->actingAsRole('Staff');
        $group = Group::factory()->create();
        $members = [Customer::factory()->create(['name' => 'Anil']), Customer::factory()->create(['name' => 'Zoya'])];
        Customer::factory()->create(['name' => 'Anil Outsider']);
        $group->customers()->attach(array_column($members, 'id'));

        $this->getJson("/api/v1/groups/{$group->id}/customers?search=Ani")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $members[0]->id)
            ->assertJsonPath('data.0.customer_id', $members[0]->fresh()->customer_id);

        $this->getJson("/api/v1/groups/{$group->id}/customers?sort=created_at&direction=desc")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_deactivated_records_cannot_gain_members(): void
    {
        $admin = $this->actingAsRole('Super Admin');
        $group = Group::factory()->create();
        $customer = Customer::factory()->create();

        $customer->setActive(false, $admin);
        $this->postJson("/api/v1/groups/{$group->id}/customers", ['customer_id' => $customer->id])->assertStatus(409);

        $this->deleteJson("/api/v1/groups/{$group->id}")->assertOk()->assertJsonPath('data.is_active', false);
        $customer->setActive(true, $admin);
        $this->postJson("/api/v1/groups/{$group->id}/customers", ['customer_id' => $customer->id])->assertStatus(409);
        $this->patchJson("/api/v1/groups/{$group->id}", ['name' => 'New'])->assertStatus(409);
        $this->postJson("/api/v1/groups/{$group->id}/reactivate")->assertOk()->assertJsonPath('data.is_active', true);
    }

    public function test_group_access_alone_does_not_reveal_members_or_customer_groups(): void
    {
        $group = Group::factory()->create();
        Role::findOrCreate('Groups only', 'web')->givePermissionTo('groups.view');
        Role::findOrCreate('Customers only', 'web')->givePermissionTo('customers.view');
        $customer = Customer::factory()->create();

        $this->actingAsRole('Groups only');
        $this->getJson("/api/v1/groups/{$group->id}/customers")->assertForbidden();

        $this->actingAsRole('Customers only');
        $this->getJson("/api/v1/customers/{$customer->id}")->assertOk()->assertJsonMissingPath('data.groups');
    }
}
