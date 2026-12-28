<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementField;
use App\Models\User;
use Database\Seeders\MeasurementFieldSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private const PASSWORD = 'Old-Password-12!';

    private function signIn(string $email, string $password = self::PASSWORD)
    {
        return $this->withHeader('Referer', 'http://127.0.0.1:5173')
            ->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password]);
    }

    public function test_changing_your_own_password_in_admin_management_keeps_you_signed_in(): void
    {
        $admin = User::factory()->create(['password' => self::PASSWORD]);
        $admin->assignRole('Super Admin');
        $this->signIn($admin->email)->assertOk();
        $this->withSession(['auth.password_confirmed_at' => time()]);

        $this->patchJson("/api/v1/admins/{$admin->id}", ['password' => 'New-Password-34!', 'password_confirmation' => 'New-Password-34!'])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me')->assertOk();
        $this->patchJson("/api/v1/admins/{$admin->id}", ['name' => 'Same', 'password' => null])->assertOk();
    }

    public function test_sign_ins_are_logged_and_limited_per_account(): void
    {
        $admin = User::factory()->create(['password' => self::PASSWORD]);

        foreach (range(1, 5) as $attempt) {
            $this->signIn($admin->email, 'wrong')->assertStatus(422);
        }
        $this->signIn($admin->email, 'wrong')->assertStatus(429);
        // Someone else at the same address is not locked out.
        $this->signIn(User::factory()->create(['password' => self::PASSWORD])->email)->assertOk();

        $this->assertSame(5, AuditLog::where('action', 'auth.sign_in_failed')->count());
        $this->assertSame(1, AuditLog::where('action', 'auth.signed_in')->count());
        $this->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertSame(1, AuditLog::where('action', 'auth.signed_out')->count());
    }

    public function test_password_guesses_while_signed_in_are_logged_and_limited(): void
    {
        $admin = $this->actingAsRole('Staff');
        $guess = fn () => $this->patchJson('/api/v1/auth/profile', ['name' => 'A', 'email' => 'other@example.com', 'current_password' => 'wrong']);

        foreach (range(1, 5) as $attempt) {
            $guess()->assertStatus(422);
        }
        $guess()->assertStatus(429);
        $this->assertSame(5, AuditLog::where('action', 'auth.password_check_failed')->where('user_id', $admin->id)->count());
    }

    public function test_a_sign_in_with_odd_input_is_refused_without_crashing(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => ['a'], 'password' => 'x'])->assertJsonValidationErrors('email');
    }

    public function test_every_password_check_logs_a_wrong_password(): void
    {
        $this->actingAsRole('Staff');
        $this->postJson('/api/v1/auth/confirm-password', ['password' => 'wrong'])->assertStatus(422);
        $this->postJson('/api/v1/auth/password', ['current_password' => 'wrong', 'password' => 'New-Password-34!', 'password_confirmation' => 'New-Password-34!'])->assertStatus(422);
        // A missing password is not a guess.
        $this->postJson('/api/v1/auth/confirm-password', [])->assertStatus(422);

        $this->assertSame(2, AuditLog::where('action', 'auth.password_check_failed')->count());
    }

    public function test_adding_and_removing_cloth_is_logged(): void
    {
        $this->actingAsRole('Super Admin');
        $order = $this->postJson('/api/v1/orders', [
            'customer_id' => Customer::factory()->create()->id, 'order_date' => '2026-01-02',
            'items' => [['garment' => 'cap', 'quantity' => 1, 'unit_price' => '100']],
        ])->json('data');
        $cloth = InventoryItem::create(['name' => 'Blue', 'unit' => 'metre', 'category_id' => InventoryCategory::create(['name' => 'Cloth'])->id]);
        $url = "/api/v1/orders/{$order['id']}/items/{$order['items'][0]['id']}/cloths";

        $added = $this->postJson($url, ['inventory_item_id' => $cloth->id, 'quantity' => '2.5'])->assertOk()->json('data.items.0.cloths.0.id');
        $this->deleteJson("$url/$added")->assertOk();

        $removed = AuditLog::where('action', 'order.cloth_removed')->sole();
        $this->assertSame($cloth->id, $removed->details['inventory_item_id']);
        $this->assertSame($order['items'][0]['id'], $removed->details['order_item_id']);
        $this->assertSame(1, AuditLog::where('action', 'order.cloth_added')->count());
    }

    public function test_signed_out_api_requests_are_refused_without_crashing(): void
    {
        $this->get('/api/v1/orders')->assertStatus(401);
    }

    public function test_deactivating_is_logged(): void
    {
        $this->actingAsRole('Super Admin');
        $id = Customer::factory()->create()->id;
        $this->deleteJson("/api/v1/customers/$id")->assertOk();
        $this->postJson("/api/v1/customers/$id/reactivate")->assertOk();

        $this->assertSame(['customer.deactivated', 'customer.reactivated'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_the_fields_screen_can_save_a_field_and_bad_values_are_refused(): void
    {
        $this->seed(MeasurementFieldSeeder::class);
        $this->actingAsRole('Super Admin');
        $field = MeasurementField::where('code', 'shirt_chest')->first();

        $this->patchJson("/api/v1/measurement-fields/{$field->id}", $field->only(['category', 'label', 'data_type', 'unit', 'is_required', 'sort_order']) + ['is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);

        $customer = Customer::factory()->create()->id;
        $this->postJson("/api/v1/customers/$customer/measurements", ['measured_on' => '2026-01-02', 'values' => [$field->id => ['a']]])
            ->assertJsonValidationErrors("values.{$field->id}");
    }

    public function test_a_returned_payment_cannot_be_voided_into_an_overpayment(): void
    {
        $this->actingAsRole('Super Admin');
        $id = $this->postJson('/api/v1/orders', [
            'customer_id' => Customer::factory()->create()->id, 'order_date' => '2026-01-02',
            'items' => [['garment' => 'cap', 'quantity' => 1, 'unit_price' => '100']],
        ])->json('data.id');
        $pay = fn (string $type, int $amount) => $this->postJson("/api/v1/orders/$id/payments", ['type' => $type, 'amount' => $amount, 'method' => 'cash', 'paid_on' => '2026-01-02'])->assertSuccessful();

        $pay('partial', 100);
        $pay('refund', 50);
        $pay('partial', 50);
        $refund = collect($this->getJson("/api/v1/orders/$id")->json('data.payments'))->firstWhere('type', 'refund')['id'];

        $this->postJson("/api/v1/orders/$id/payments/$refund/void", ['reason' => 'Mistake'])->assertStatus(409);
    }

    public function test_order_roles_need_the_screens_an_order_uses(): void
    {
        $this->actingAsRole('Super Admin');
        $this->postJson('/api/v1/roles', ['name' => 'Counter', 'permissions' => ['orders.view', 'orders.create', 'customers.view']])
            ->assertJsonValidationErrors('permissions');
    }
}
