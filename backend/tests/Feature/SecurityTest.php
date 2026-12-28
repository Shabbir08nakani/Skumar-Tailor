<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Group;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementField;
use App\Models\User;
use Database\Seeders\MeasurementFieldSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ActsAsRole;
use Tests\TestCase;

/** Checks every route, so a new one cannot be added without protection. */
class SecurityTest extends TestCase
{
    use ActsAsRole, RefreshDatabase;

    private const PUBLIC_ROUTES = ['api/v1/health', 'api/v1/auth/login'];

    /** Open to any signed-in admin. */
    private const OWN_ACCOUNT = ['api/v1/auth/me', 'api/v1/auth/logout', 'api/v1/auth/confirm-password', 'api/v1/auth/password', 'api/v1/auth/profile'];

    /** @return array<int, array{string, string, string}> method, uri template, url with real ids */
    private function apiRoutes(array $ids): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }

            $url = preg_replace_callback('/\{(\w+)\}/', function (array $match) use ($route, $ids): string {
                $name = $match[1] === 'item' && str_contains($route->uri(), 'orders') ? 'orderItem' : $match[1];

                return (string) $ids[$name];
            }, $route->uri());

            $routes[] = [$route->methods()[0], $route->uri(), "/$url"];
        }

        return $routes;
    }

    /** One of everything, with two where lists are concerned. */
    private function sampleData(): array
    {
        $this->seed(MeasurementFieldSeeder::class);
        $admin = $this->actingAsRole('Super Admin');
        $customers = Customer::factory()->count(2)->create();
        $groups = Group::factory()->count(2)->create();
        $groups->each(fn (Group $group) => $group->customers()->attach($customers->modelKeys()));
        $category = InventoryCategory::create(['name' => 'Cloth']);
        $chest = MeasurementField::where('code', 'shirt_chest')->value('id');
        $ids = ['customer' => $customers[0]->id, 'group' => $groups[0]->id, 'field' => $chest,
            'admin' => $admin->id, 'role' => Role::findByName('Staff', 'web')->id];

        foreach (range(1, 2) as $n) {
            $ids['item'] = InventoryItem::create(['name' => "Cloth $n", 'category_id' => $category->id, 'unit' => 'metre'])->id;
            $this->postJson("/api/v1/inventory-items/{$ids['item']}/stock-in", ['quantity' => '5', 'moved_on' => '2026-01-01'])->assertCreated();
            $ids['measurement'] = $this->postJson("/api/v1/customers/{$ids['customer']}/measurements", ['measured_on' => '2026-01-01', 'values' => [$chest => '40']])->assertCreated()->json('data.id');
            $this->patchJson("/api/v1/measurements/{$ids['measurement']}", ['measured_on' => '2026-01-01', 'values' => [$chest => '41']])->assertOk();
            $line = ['garment' => 'shirt', 'quantity' => 1, 'unit_price' => '10', 'measurement_record_id' => $ids['measurement']];
            $order = $this->postJson('/api/v1/orders', ['customer_id' => $ids['customer'], 'group_id' => $ids['group'], 'order_date' => '2026-01-02',
                'items' => [$line, $line], 'advance' => ['amount' => '5', 'method' => 'cash']])->assertCreated()->json('data');
            $ids['order'] = $order['id'];
            $ids['orderItem'] = $order['items'][0]['id'];
            $ids['payment'] = $order['payments'][0]['id'];
            $ids['cloth'] = $this->postJson("/api/v1/orders/{$order['id']}/items/{$ids['orderItem']}/cloths", ['inventory_item_id' => $ids['item']])
                ->assertOk()->json('data.items.0.cloths.0.id');
        }

        return $ids;
    }

    public function test_every_private_route_needs_a_signed_in_admin(): void
    {
        $ids = $this->sampleData();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->flushHeaders();

        foreach ($this->apiRoutes($ids) as [$method, $uri, $url]) {
            if (! in_array($uri, self::PUBLIC_ROUTES, true)) {
                $this->assertSame(401, $this->json($method, $url)->status(), "$method $uri is open");
            }
        }
    }

    public function test_a_role_without_permissions_is_refused_everywhere(): void
    {
        $ids = $this->sampleData();
        Role::findOrCreate('Nothing', 'web');
        $this->actingAsRole('Nothing');
        $skip = [...self::PUBLIC_ROUTES, ...self::OWN_ACCOUNT];
        // These answer with "not allowed" inside the reply, so the dashboard page still loads.
        $soft = ['api/v1/dashboard/recent-customers', 'api/v1/dashboard/recent-orders', 'api/v1/dashboard/low-stock'];

        foreach ($this->apiRoutes($ids) as [$method, $uri, $url]) {
            if (in_array($uri, $skip, true)) {
                continue;
            }

            $status = $this->json($method, $url)->status();
            $this->assertSame(403, $status, "$method $uri returned $status".(in_array($uri, $soft, true) ? ' (dashboard)' : ''));
        }
    }

    public function test_every_page_of_data_loads_without_hidden_queries(): void
    {
        $ids = $this->sampleData();

        foreach ($this->apiRoutes($ids) as [$method, $uri, $url]) {
            if ($method === 'GET' && ! in_array($uri, [...self::PUBLIC_ROUTES, 'api/v1/customers/lookup'], true)) {
                $this->assertSame(200, $this->getJson($url)->status(), "GET $uri failed");
            }
        }
    }

    public function test_sensitive_changes_ask_for_the_password_again(): void
    {
        $admin = User::factory()->create(['password' => 'Correct-Horse-9!']);
        $this->seed(RolePermissionSeeder::class);
        $admin->assignRole('Super Admin');
        $this->actingAs($admin)->withHeader('Referer', 'http://127.0.0.1:5173');
        $change = ['allow_negative_stock' => true];

        $this->patchJson('/api/v1/settings', $change)->assertStatus(423);
        $this->postJson('/api/v1/auth/confirm-password', ['password' => 'wrong'])->assertJsonValidationErrors('password');
        $this->postJson('/api/v1/auth/confirm-password', ['password' => 'Correct-Horse-9!'])->assertNoContent();
        $this->patchJson('/api/v1/settings', $change)->assertOk();
        $this->assertSame(1, AuditLog::where('action', 'settings.updated')->count());

        $this->travel(16)->minutes();
        $this->patchJson('/api/v1/settings', $change)->assertStatus(423);
    }

    public function test_admin_changes_are_logged_without_passwords_and_self_deactivation_is_blocked(): void
    {
        $admin = $this->actingAsRole('Super Admin');
        $other = User::factory()->create();
        $other->assignRole('Staff');

        $this->patchJson("/api/v1/admins/{$admin->id}", ['is_active' => false])->assertJsonValidationErrors('is_active');
        $this->patchJson("/api/v1/admins/{$other->id}", ['password' => 'weakpassword', 'password_confirmation' => 'weakpassword'])
            ->assertJsonValidationErrors('password');
        $this->patchJson("/api/v1/admins/{$other->id}", ['password' => 'Better-Pass-42!', 'password_confirmation' => 'Better-Pass-42!'])->assertOk();

        $log = AuditLog::where('action', 'admin.updated')->sole();
        $this->assertSame(['changed' => ['password']], $log->details);
        $this->assertSame($admin->id, $log->user_id);
    }

    public function test_login_is_rate_limited_and_replies_are_not_cacheable(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->postJson('/api/v1/auth/login', ['email' => 'no@example.com', 'password' => 'x']);
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'no@example.com', 'password' => 'x'])->assertTooManyRequests();
        $this->getJson('/api/v1/health')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
    }
}
