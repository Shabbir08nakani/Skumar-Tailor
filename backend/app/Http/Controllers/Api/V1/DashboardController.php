<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        return response()->json([
            'data' => [
                'customers' => $this->countMetric('customers'),
                'groups' => $this->countMetric('groups'),
                'orders' => $this->orderCountMetric(),
                'jodi_sold' => $this->jodiMetric(),
                'available_stock' => $this->stockMetric(),
            ],
        ]);
    }

    public function recentCustomers(Request $request): JsonResponse
    {
        if (! $request->user()->can('customers.view')) {
            return $this->unavailableCollection('You do not have permission to view customers.');
        }

        if (! Schema::hasTable('customers')) {
            return $this->unavailableCollection('Customer data is available after the Customer module is implemented.');
        }

        $columns = array_values(array_filter(
            ['id', 'customer_id', 'name', 'mobile_number', 'created_at'],
            fn (string $column): bool => Schema::hasColumn('customers', $column),
        ));

        if (! in_array('id', $columns, true)) {
            return $this->unavailableCollection('The customer table does not yet have the expected identifier.');
        }

        return response()->json([
            'data' => [
                'available' => true,
                'records' => DB::table('customers')
                    ->select($columns)
                    ->orderByDesc(Schema::hasColumn('customers', 'created_at') ? 'created_at' : 'id')
                    ->limit(5)
                    ->get(),
            ],
        ]);
    }

    public function recentOrders(): JsonResponse
    {
        if (! Schema::hasTable('orders')) {
            return $this->unavailableCollection('Order data is available after the Order module is implemented.');
        }

        if (Schema::hasColumn('orders', 'status')) {
            return $this->unavailableCollection('Order status rules, including cancelled orders, must be defined before this metric is shown.');
        }

        $columns = array_values(array_filter(
            ['id', 'order_number', 'customer_id', 'order_date', 'jodi_quantity', 'total_amount', 'created_at'],
            fn (string $column): bool => Schema::hasColumn('orders', $column),
        ));

        if (! in_array('id', $columns, true)) {
            return $this->unavailableCollection('The order table does not yet have the expected identifier.');
        }

        return response()->json([
            'data' => [
                'available' => true,
                'records' => DB::table('orders')
                    ->select($columns)
                    ->orderByDesc(Schema::hasColumn('orders', 'order_date') ? 'order_date' : 'id')
                    ->limit(5)
                    ->get(),
            ],
        ]);
    }

    public function lowStock(): JsonResponse
    {
        if (! Schema::hasTable('inventory_items')) {
            return $this->unavailableCollection('Stock alerts are available after the Inventory module is implemented.');
        }

        foreach (['available_quantity', 'minimum_stock'] as $requiredColumn) {
            if (! Schema::hasColumn('inventory_items', $requiredColumn)) {
                return $this->unavailableCollection('Inventory quantity and minimum-stock fields are not available yet.');
            }
        }

        $nameColumn = Schema::hasColumn('inventory_items', 'name')
            ? 'name'
            : (Schema::hasColumn('inventory_items', 'item_name') ? 'item_name' : null);

        $columns = array_values(array_filter(
            ['id', $nameColumn, 'item_code', 'available_quantity', 'minimum_stock'],
            fn (?string $column): bool => $column !== null && Schema::hasColumn('inventory_items', $column),
        ));

        $query = DB::table('inventory_items')
            ->select($columns)
            ->whereColumn('available_quantity', '<=', 'minimum_stock');

        if (Schema::hasColumn('inventory_items', 'status')) {
            $query->where('status', 'active');
        }

        return response()->json([
            'data' => [
                'available' => true,
                'records' => $query->orderBy('available_quantity')->limit(10)->get(),
            ],
        ]);
    }

    private function countMetric(string $table): array
    {
        if (! Schema::hasTable($table)) {
            return $this->unavailableMetric(ucfirst($table).' data is available after its module is implemented.');
        }

        return ['available' => true, 'value' => DB::table($table)->count()];
    }

    private function orderCountMetric(): array
    {
        if (! Schema::hasTable('orders')) {
            return $this->unavailableMetric('Order data is available after the Order module is implemented.');
        }

        if (Schema::hasColumn('orders', 'status')) {
            return $this->unavailableMetric('Order status rules, including cancelled orders, must be defined before this metric is shown.');
        }

        return ['available' => true, 'value' => DB::table('orders')->count()];
    }

    private function jodiMetric(): array
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'jodi_quantity')) {
            return $this->unavailableMetric('Jodi totals are available after the Order module defines its quantity field.');
        }

        if (Schema::hasColumn('orders', 'status')) {
            return $this->unavailableMetric('Order status rules, including cancelled orders, must be defined before this metric is shown.');
        }

        return ['available' => true, 'value' => (int) DB::table('orders')->sum('jodi_quantity')];
    }

    private function stockMetric(): array
    {
        if (! Schema::hasTable('inventory_items')) {
            return $this->unavailableMetric('Stock totals are available after the Inventory module is implemented.');
        }

        if (! Schema::hasColumn('inventory_items', 'available_quantity')) {
            return $this->unavailableMetric('The available-quantity field is not available yet.');
        }

        $query = DB::table('inventory_items');

        if (Schema::hasColumn('inventory_items', 'status')) {
            $query->where('status', 'active');
        }

        return ['available' => true, 'value' => (float) $query->sum('available_quantity')];
    }

    private function unavailableMetric(string $reason): array
    {
        return ['available' => false, 'value' => null, 'reason' => $reason];
    }

    private function unavailableCollection(string $reason): JsonResponse
    {
        return response()->json([
            'data' => [
                'available' => false,
                'records' => [],
                'reason' => $reason,
            ],
        ]);
    }
}
