<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private int $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = InventoryCategory::create(['name' => 'Cloth'])->id;
        $this->actingAsRole('Super Admin');
    }

    private function item(array $extra = []): int
    {
        return $this->postJson('/api/v1/inventory-items', [
            'name' => 'Blue cotton', 'category_id' => $this->category, 'unit' => 'metre', 'minimum_stock' => '5', ...$extra,
        ])->assertCreated()->json('data.id');
    }

    private function move(int $item, string $action, string $quantity, array $extra = [])
    {
        return $this->postJson("/api/v1/inventory-items/$item/$action", ['quantity' => $quantity, 'moved_on' => '2026-01-15', ...$extra]);
    }

    public function test_cloth_keeps_its_own_number_or_gets_one(): void
    {
        $own = $this->item(['item_code' => ' cl-101 ']);
        $generated = $this->item(['name' => 'White linen']);

        $this->getJson("/api/v1/inventory-items/$own")->assertJsonPath('data.item_code', 'CL-101');
        $this->getJson("/api/v1/inventory-items/$generated")->assertJsonPath('data.item_code', sprintf('ITM-%06d', $generated));
        $this->getJson('/api/v1/inventory-items?search=CL-101')->assertJsonCount(1, 'data');
        $base = ['name' => 'X', 'category_id' => $this->category, 'unit' => 'metre'];
        $this->postJson('/api/v1/inventory-items', [...$base, 'item_code' => 'CL-101'])->assertJsonValidationErrors('item_code');
        $this->postJson('/api/v1/inventory-items', [...$base, 'item_code' => 'ITM-000009'])->assertJsonValidationErrors('item_code');
    }

    public function test_the_balance_follows_every_movement(): void
    {
        $id = $this->item(['opening_quantity' => '20.5']);

        $this->move($id, 'stock-in', '4.25')->assertCreated()->assertJsonPath('data.balance_after', '24.75');
        $this->move($id, 'stock-out', '20', ['reason' => 'Cutting'])->assertCreated()->assertJsonPath('data.balance_after', '4.75');
        $wrong = $this->move($id, 'adjust', '0.75', ['direction' => 'decrease', 'reason' => 'Damaged'])->json('data.id');
        $this->move($id, 'adjust', '0.75', ['direction' => 'increase', 'reason' => 'Not damaged', 'corrects_movement_id' => $wrong])
            ->assertJsonPath('data.balance_after', '4.75')
            ->assertJsonPath('data.corrects_movement_id', $wrong);

        $this->getJson("/api/v1/inventory-items/$id")->assertJsonPath('data.available_quantity', '4.75')->assertJsonPath('data.is_low', true);
        $this->getJson("/api/v1/inventory-items/$id/movements")->assertJsonCount(5, 'data');
        $this->getJson('/api/v1/inventory-items?low_stock=1')->assertJsonCount(1, 'data');
    }

    public function test_quantities_follow_the_unit_and_need_reasons(): void
    {
        $buttons = $this->item(['unit' => 'piece', 'name' => 'Buttons']);
        $cloth = $this->item();

        $this->move($buttons, 'stock-in', '2.5')->assertJsonValidationErrors('quantity');
        $this->move($cloth, 'stock-in', '2.555')->assertJsonValidationErrors('quantity');
        $this->move($cloth, 'stock-in', '0')->assertJsonValidationErrors('quantity');
        $this->move($cloth, 'stock-out', '1')->assertJsonValidationErrors('reason');
        $this->move($cloth, 'adjust', '1', ['reason' => 'x'])->assertJsonValidationErrors('direction');

        $this->move($cloth, 'stock-in', '1')->assertCreated();
        $this->patchJson("/api/v1/inventory-items/$cloth", ['unit' => 'piece'])->assertJsonValidationErrors('unit');
    }

    public function test_stock_cannot_go_below_zero_unless_a_super_admin_allows_it(): void
    {
        $id = $this->item(['opening_quantity' => '2']);

        $this->move($id, 'stock-out', '3', ['reason' => 'x'])->assertJsonValidationErrors('quantity');
        $this->patchJson('/api/v1/settings', ['allow_negative_stock' => true])->assertOk();

        $this->actingAsRole('Staff');
        $this->move($id, 'stock-out', '3', ['reason' => 'x'])->assertJsonValidationErrors('quantity');

        $this->actingAsRole('Super Admin');
        $this->move($id, 'stock-out', '3', ['reason' => 'Sold ahead of delivery'])->assertJsonPath('data.balance_after', '-1');
    }

    public function test_movements_cannot_be_changed_and_staff_permissions_are_limited(): void
    {
        $id = $this->item(['opening_quantity' => '10']);
        $this->actingAsRole('Staff');

        $this->move($id, 'stock-in', '1')->assertCreated();
        $this->move($id, 'adjust', '1', ['direction' => 'increase', 'reason' => 'x'])->assertForbidden();
        $this->patchJson("/api/v1/inventory-items/$id", ['name' => 'x'])->assertForbidden();
        $this->deleteJson("/api/v1/inventory-items/$id")->assertForbidden();
        $this->getJson('/api/v1/settings')->assertForbidden();

        $this->expectException(LogicException::class);
        InventoryMovement::first()->update(['quantity' => 99]);
    }

    public function test_a_deactivated_item_takes_no_movements(): void
    {
        $id = $this->item();

        $this->deleteJson("/api/v1/inventory-items/$id")->assertOk()->assertJsonPath('data.is_active', false);
        $this->move($id, 'stock-in', '1')->assertStatus(409);
        $this->postJson("/api/v1/inventory-items/$id/reactivate")->assertOk();
        $this->move($id, 'stock-in', '1')->assertCreated();
    }
}
