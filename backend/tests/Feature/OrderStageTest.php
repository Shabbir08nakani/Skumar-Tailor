<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class OrderStageTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private function order(): int
    {
        return $this->postJson('/api/v1/orders', [
            'customer_id' => Customer::factory()->create()->id, 'order_date' => '2026-01-02',
            'items' => [['garment' => 'cap', 'quantity' => 1, 'unit_price' => '10']],
        ])->assertCreated()->json('data.id');
    }

    public function test_an_order_moves_one_stage_at_a_time_and_keeps_who_moved_it(): void
    {
        $staff = $this->actingAsRole('Staff');
        $id = $this->order();
        $move = fn (string $stage) => $this->postJson("/api/v1/orders/$id/stage", ['stage' => $stage]);

        $move('stitching')->assertStatus(409);
        $move('delivered')->assertJsonValidationErrors('stage');
        $move('cutting')->assertOk()->assertJsonPath('data.status', 'cutting');
        $this->patchJson("/api/v1/orders/$id", ['items' => [['garment' => 'cap', 'quantity' => 2, 'unit_price' => '10']]])->assertStatus(409);
        $move('received')->assertOk();
        $move('cutting')->assertOk();
        $move('stitching')->assertOk();
        $this->postJson("/api/v1/orders/$id/deliver")->assertStatus(409);
        $this->postJson("/api/v1/orders/$id/complete")->assertOk();
        $move('stitching')->assertStatus(409);
        $stages = $this->postJson("/api/v1/orders/$id/deliver")->assertOk()->json('data.stages');

        $this->assertSame(['received', 'cutting', 'received', 'cutting', 'stitching', 'completed', 'delivered'], array_column($stages, 'status'));
        $this->assertSame([$staff->name], array_values(array_unique(array_column($stages, 'by'))));
        $this->getJson('/api/v1/orders?status=delivered')->assertJsonCount(1, 'data');
    }
}
