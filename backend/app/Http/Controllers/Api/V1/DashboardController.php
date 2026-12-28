<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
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
                'orders' => ['available' => true, 'value' => $this->liveOrders()->count()],
                'items_sold' => $this->itemsSoldMetric(),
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

    public function recentOrders(Request $request): JsonResponse
    {
        if (! $request->user()->can('viewAny', Order::class)) {
            return $this->unavailableCollection('You do not have permission to view orders.');
        }

        return response()->json([
            'data' => [
                'available' => true,
                'records' => Order::query()
                    ->latest('id')
                    ->limit(5)
                    ->get(['id', 'order_number', 'order_date', 'status', 'total_amount']),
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

    /** Cancelled orders are left out of every total. */
    private function liveOrders(): Builder
    {
        return Order::query()->where('status', '!=', Order::CANCELLED);
    }

    private function itemsSoldMetric(): array
    {
        $sold = OrderItem::query()->whereIn('order_id', $this->liveOrders()->select('id'))->sum('quantity');

        return ['available' => true, 'value' => (int) $sold];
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
