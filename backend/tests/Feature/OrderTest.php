<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Group;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementField;
use App\Models\Order;
use Database\Seeders\MeasurementFieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private Customer $customer;

    private int $measurement;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MeasurementFieldSeeder::class);
        $this->customer = Customer::factory()->create();
        $this->actingAsRole('Super Admin');
        $this->measurement = $this->measure($this->customer, ['shirt_chest' => '40', 'trouser_waist' => '32']);
    }

    private function measure(Customer $customer, array $values): int
    {
        $byId = collect($values)->mapWithKeys(fn ($value, $code) => [MeasurementField::where('code', $code)->value('id') => $value]);

        return $this->postJson("/api/v1/customers/{$customer->id}/measurements", ['measured_on' => '2026-01-10', 'values' => $byId->all()])
            ->assertCreated()->json('data.id');
    }

    private function item(string $garment, int $quantity, string $price, array $extra = []): array
    {
        return ['garment' => $garment, 'quantity' => $quantity, 'unit_price' => $price, 'measurement_record_id' => $this->measurement, ...$extra];
    }

    private function payload(array $extra = []): array
    {
        return [
            'customer_id' => $this->customer->id,
            'order_date' => '2026-01-15',
            'items' => [$this->item('Shirt', 2, '450.50'), $this->item('trouser', 3, '600')],
            ...$extra,
        ];
    }

    private function order(array $extra = []): array
    {
        return $this->postJson('/api/v1/orders', $this->payload($extra))->assertCreated()->json('data');
    }

    private function pay(int $order, string $amount, string $type = 'partial')
    {
        return $this->postJson("/api/v1/orders/$order/payments", ['type' => $type, 'amount' => $amount, 'paid_on' => '2026-01-16', 'method' => 'cash']);
    }

    public function test_an_order_holds_any_mix_of_items_each_with_its_own_measurement(): void
    {
        $order = $this->order(['advance' => ['amount' => '1000', 'method' => 'upi']]);

        $this->assertSame(sprintf('ORD-%06d', $order['id']), $order['order_number']);
        $this->assertSame('2701.00', $order['total_amount']);
        $this->assertSame('1000.00', $order['paid_amount']);
        $this->assertSame('1701.00', $order['balance']);
        $this->assertSame('partially_paid', $order['payment_status']);
        $this->assertSame(['chest'], array_map('strtolower', array_column($order['items'][0]['measurements'], 'label')));
        $this->assertSame('32', $order['items'][1]['measurements'][0]['value']);
        $this->getJson("/api/v1/measurements/{$this->measurement}")->assertJsonPath('data.is_used', true);
        $this->getJson("/api/v1/orders?search={$order['order_number']}")->assertJsonPath('data.0.quantity', 5);
        $this->getJson("/api/v1/customers/{$this->customer->id}/orders")->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/dashboard/summary')->assertJsonPath('data.items_sold.value', 5);
    }

    public function test_items_need_a_measurement_that_belongs_to_the_customer_and_covers_the_garment(): void
    {
        $other = $this->measure(Customer::factory()->create(), ['shirt_chest' => '38']);
        $shirtOnly = $this->measure($this->customer, ['shirt_chest' => '41']);

        foreach ([null, $other] as $bad) {
            $this->postJson('/api/v1/orders', $this->payload(['items' => [$this->item('shirt', 1, '1', ['measurement_record_id' => $bad])]]))
                ->assertJsonValidationErrors('items.0.measurement_record_id');
        }

        $this->postJson('/api/v1/orders', $this->payload(['items' => [$this->item('trouser', 1, '1', ['measurement_record_id' => $shirtOnly])]]))
            ->assertJsonValidationErrors('items.0.measurement_record_id');

        // A garment with no measurement fields needs none.
        $this->order(['items' => [$this->item('cap', 4, '100', ['measurement_record_id' => null])]]);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_the_order_keeps_its_measurement_until_told_to_take_the_latest(): void
    {
        $order = $this->order();
        $items = [
            $this->item('shirt', 2, '450.50', ['id' => $order['items'][0]['id']]),
            $this->item('trouser', 3, '600', ['id' => $order['items'][1]['id']]),
        ];
        $chest = MeasurementField::where('code', 'shirt_chest')->first();

        $this->patchJson("/api/v1/measurements/{$this->measurement}", ['measured_on' => '2026-01-10', 'values' => [$chest->id => '44'], 'confirm_used' => true]);
        $chest->update(['label' => 'Chest round']);

        $this->patchJson("/api/v1/orders/{$order['id']}", ['items' => $items])
            ->assertOk()
            ->assertJsonPath('data.items.0.measurements.0.value', '40')
            ->assertJsonPath('data.items.0.measurements.0.label', 'Chest');

        $items[0]['refresh_measurement'] = true;
        $this->patchJson("/api/v1/orders/{$order['id']}", ['items' => $items])
            ->assertOk()
            ->assertJsonPath('data.items.0.measurements.0.value', '44');
        $this->assertDatabaseHas('order_item_measurements', ['order_item_id' => $items[0]['id'], 'value' => '40']);
    }

    public function test_payments_cannot_exceed_the_balance_and_wrong_ones_are_voided(): void
    {
        $id = $this->order()['id'];

        $this->pay($id, '3000')->assertJsonValidationErrors('amount');
        $this->pay($id, '0')->assertJsonValidationErrors('amount');
        $this->pay($id, '1.001')->assertJsonValidationErrors('amount');
        $payment = $this->pay($id, '2701', 'final')->assertOk()->assertJsonPath('data.payment_status', 'paid')->json('data.payments.0.id');
        $this->pay($id, '1')->assertJsonValidationErrors('amount');

        $this->postJson("/api/v1/orders/$id/payments/$payment/void", ['reason' => 'Entered twice'])
            ->assertOk()
            ->assertJsonPath('data.paid_amount', '0.00')
            ->assertJsonPath('data.payment_status', 'unpaid');
        $this->postJson("/api/v1/orders/$id/payments/$payment/void", ['reason' => 'Again'])->assertStatus(409);

        $other = $this->order()['id'];
        $this->postJson("/api/v1/orders/$other/payments/$payment/void", ['reason' => 'Wrong order'])->assertNotFound();
    }

    public function test_orders_move_from_received_to_completed_to_delivered(): void
    {
        $id = $this->order()['id'];

        $this->postJson("/api/v1/orders/$id/deliver")->assertStatus(409);
        $this->postJson("/api/v1/orders/$id/complete")->assertOk()->assertJsonPath('data.status', 'completed');
        $this->patchJson("/api/v1/orders/$id", ['items' => [$this->item('shirt', 1, '1')]])->assertStatus(409);
        $this->patchJson("/api/v1/orders/$id", ['notes' => 'Call first'])->assertOk();
        $this->postJson("/api/v1/orders/$id/deliver")->assertOk()->assertJsonPath('data.status', 'delivered');
        $this->pay($id, '100')->assertOk();
        $this->postJson("/api/v1/orders/$id/cancel", ['cancelled_by_party' => 'client', 'reason' => 'x', 'money_returned' => false])->assertStatus(409);
    }

    public function test_cancelling_a_paid_order_asks_whether_money_was_returned(): void
    {
        $returned = $this->order(['advance' => ['amount' => '500', 'method' => 'cash']])['id'];
        $kept = $this->order(['advance' => ['amount' => '500', 'method' => 'cash']])['id'];
        $cancel = ['cancelled_by_party' => 'client', 'reason' => 'Changed mind'];

        $this->postJson("/api/v1/orders/$returned/cancel", $cancel)->assertJsonValidationErrors('money_returned');
        $this->postJson("/api/v1/orders/$returned/cancel", [...$cancel, 'money_returned' => true, 'refund' => ['amount' => '900', 'method' => 'cash']])
            ->assertJsonValidationErrors('amount');
        $this->assertSame(Order::RECEIVED, Order::find($returned)->status);

        $this->postJson("/api/v1/orders/$returned/cancel", [...$cancel, 'money_returned' => true, 'refund' => ['amount' => '500', 'method' => 'cash']])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.paid_amount', '0.00')
            ->assertJsonPath('data.balance', '0.00');
        $this->postJson("/api/v1/orders/$kept/cancel", [...$cancel, 'money_returned' => false])
            ->assertOk()
            ->assertJsonPath('data.paid_amount', '500.00');

        $this->pay($kept, '1')->assertStatus(409);
        $this->getJson('/api/v1/dashboard/summary')->assertJsonPath('data.orders.value', 0)->assertJsonPath('data.items_sold.value', 0);
    }

    public function test_staff_take_orders_and_payments_but_cannot_cancel_or_void(): void
    {
        $id = $this->order()['id'];
        $this->actingAsRole('Staff');

        $payment = $this->pay($id, '100')->assertOk()->json('data.payments.0.id');
        $this->pay($id, '50', 'refund')->assertForbidden();
        $this->postJson("/api/v1/orders/$id/payments/$payment/void", ['reason' => 'x'])->assertForbidden();
        $this->postJson("/api/v1/orders/$id/cancel", ['cancelled_by_party' => 'shop', 'reason' => 'x', 'money_returned' => false])->assertForbidden();
    }

    public function test_a_group_order_needs_the_customer_to_be_a_member(): void
    {
        $group = Group::factory()->create();

        $this->postJson('/api/v1/orders', $this->payload(['group_id' => $group->id]))->assertJsonValidationErrors('group_id');
        $group->customers()->attach($this->customer->id);
        $this->order(['group_id' => $group->id]);
        $this->getJson("/api/v1/groups/{$group->id}/orders")->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_cloth_can_be_attached_at_any_stage_without_touching_stock(): void
    {
        $category = InventoryCategory::create(['name' => 'Cloth']);
        $cloth = InventoryItem::create(['item_code' => 'CL-1', 'name' => 'Blue', 'category_id' => $category->id, 'unit' => 'metre']);
        $order = $this->order();
        $url = "/api/v1/orders/{$order['id']}/items/{$order['items'][0]['id']}/cloths";

        $this->postJson("/api/v1/orders/{$order['id']}/complete")->assertOk();
        $this->postJson("/api/v1/orders/{$order['id']}/deliver")->assertOk();

        $used = $this->postJson($url, ['inventory_item_id' => $cloth->id, 'quantity' => '2.5'])
            ->assertOk()
            ->assertJsonPath('data.items.0.cloths.0.item_code', 'CL-1')
            ->assertJsonPath('data.items.0.cloths.0.quantity', '2.5')
            ->json('data.items.0.cloths.0.id');
        $this->postJson($url, ['inventory_item_id' => $cloth->id])->assertStatus(409);
        $this->assertSame('0.000', $cloth->fresh()->available_quantity);
        $this->assertDatabaseCount('inventory_movements', 0);

        // An item of another order cannot be reached through this one.
        $other = $this->order();
        $this->deleteJson("/api/v1/orders/{$other['id']}/items/{$order['items'][0]['id']}/cloths/$used")->assertNotFound();

        $this->deleteJson("$url/$used")->assertOk()->assertJsonCount(0, 'data.items.0.cloths');
        $this->postJson($url, ['inventory_item_id' => $cloth->id])->assertOk()->assertJsonPath('data.items.0.cloths.0.quantity', null);
    }
}
