<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MeasurementField;
use App\Models\MeasurementRecord;
use Database\Seeders\MeasurementFieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class MeasurementTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MeasurementFieldSeeder::class);
        $this->customer = Customer::factory()->create();
    }

    private function field(string $code): int
    {
        return MeasurementField::where('code', $code)->value('id');
    }

    private function payload(array $values, array $extra = []): array
    {
        return ['measured_on' => '2026-01-15', 'values' => $values, ...$extra];
    }

    private function record(): int
    {
        return $this->postJson(
            "/api/v1/customers/{$this->customer->id}/measurements",
            $this->payload([$this->field('shirt_chest') => '40.50', $this->field('shirt_neck') => '15'])
        )->assertCreated()->json('data.id');
    }

    public function test_a_customer_can_have_several_records_and_blank_values_are_dropped(): void
    {
        $this->actingAsRole('Staff');
        $first = $this->record();
        $this->record();

        $this->getJson("/api/v1/customers/{$this->customer->id}/measurements")->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/v1/measurements?search={$this->customer->mobile_number}")->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/measurements?search=nobody')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/measurements/$first")
            ->assertOk()
            ->assertJsonPath('data.values.'.$this->field('shirt_chest'), '40.5')
            ->assertJsonPath('data.history', []);
    }

    public function test_values_are_checked_against_their_field(): void
    {
        $this->actingAsRole('Staff');
        $url = "/api/v1/customers/{$this->customer->id}/measurements";
        $chest = $this->field('shirt_chest');

        foreach (['abc', '-1', '0', '40.123'] as $bad) {
            $this->postJson($url, $this->payload([$chest => $bad]))->assertJsonValidationErrors("values.$chest");
        }

        $this->postJson($url, $this->payload([999999 => '10']))->assertJsonValidationErrors('values.999999');
        $this->postJson($url, $this->payload([$chest => '']))->assertJsonValidationErrors('values');

        MeasurementField::where('code', 'shirt_neck')->update(['is_required' => true]);
        $this->postJson($url, $this->payload([$chest => '40']))->assertJsonValidationErrors('values.'.$this->field('shirt_neck'));
        $this->postJson($url, $this->payload([$this->field('trouser_waist') => '32']))->assertCreated();
    }

    public function test_every_change_keeps_the_previous_version(): void
    {
        $staff = $this->actingAsRole('Staff');
        $id = $this->record();
        $chest = $this->field('shirt_chest');
        $neck = $this->field('shirt_neck');

        // Saving the same details is not a change.
        $this->patchJson("/api/v1/measurements/$id", $this->payload([$chest => '40.5', $neck => '15']))
            ->assertOk()
            ->assertJsonCount(0, 'data.history');

        $this->patchJson("/api/v1/measurements/$id", $this->payload([$chest => '42', $neck => '15']))->assertOk();
        $this->patchJson("/api/v1/measurements/$id", $this->payload([$chest => '43'], ['notes' => 'Loose fit']))
            ->assertOk()
            ->assertJsonCount(2, 'data.history')
            ->assertJsonPath('data.history.0.values.0.value', '42')
            ->assertJsonPath('data.history.1.values.0.value', '40.5')
            ->assertJsonPath('data.history.1.values.0.label', 'Chest')
            ->assertJsonPath('data.history.0.changed_by', $staff->name);
    }

    public function test_a_used_record_needs_confirmation_before_it_changes(): void
    {
        $this->actingAsRole('Staff');
        $id = $this->record();
        MeasurementRecord::findOrFail($id)->markUsed();
        $data = $this->payload([$this->field('shirt_chest') => '41']);

        $this->getJson("/api/v1/measurements/$id")->assertJsonPath('data.is_used', true);
        $this->patchJson("/api/v1/measurements/$id", $data)->assertStatus(409);
        $this->patchJson("/api/v1/measurements/$id", [...$data, 'confirm_used' => true])
            ->assertOk()
            ->assertJsonCount(1, 'data.history');
    }

    public function test_deactivated_customers_keep_history_but_take_no_changes(): void
    {
        $admin = $this->actingAsRole('Super Admin');
        $id = $this->record();
        $this->customer->setActive(false, $admin);
        $data = $this->payload([$this->field('shirt_chest') => '41']);

        $this->getJson("/api/v1/measurements/$id")->assertOk();
        $this->patchJson("/api/v1/measurements/$id", $data)->assertStatus(409);
        $this->postJson("/api/v1/customers/{$this->customer->id}/measurements", $data)->assertStatus(409);
    }

    public function test_only_super_admin_manages_fields_and_saved_units_cannot_change(): void
    {
        $this->actingAsRole('Staff');
        $this->record();
        $new = ['category' => 'Shirt', 'label' => 'Bicep', 'data_type' => 'decimal', 'unit' => 'inch'];
        $this->getJson('/api/v1/measurement-fields')->assertOk()->assertJsonCount(15, 'data');
        $this->postJson('/api/v1/measurement-fields', $new)->assertForbidden();

        $this->actingAsRole('Super Admin');
        $this->postJson('/api/v1/measurement-fields', $new)->assertCreated()->assertJsonPath('data.code', 'shirt_bicep');
        $this->postJson('/api/v1/measurement-fields', $new)->assertJsonValidationErrors('code');

        $chest = $this->field('shirt_chest');
        $this->patchJson("/api/v1/measurement-fields/$chest", ['unit' => 'cm'])->assertJsonValidationErrors('unit');
        $this->patchJson("/api/v1/measurement-fields/$chest", ['label' => 'Chest round', 'unit' => 'inch', 'is_active' => false])
            ->assertOk();
    }
}
