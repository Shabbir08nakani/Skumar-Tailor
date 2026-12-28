<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Group;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Quantity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $sold = OrderItem::query()->whereIn('order_id', $this->liveOrders()->select('id'))->sum('quantity');

        return response()->json([
            'data' => [
                'customers' => $this->metric(Customer::count()),
                'groups' => $this->metric(Group::count()),
                'orders' => $this->metric($this->liveOrders()->count()),
                'items_sold' => $this->metric((int) $sold),
                'available_stock' => $this->metric($this->stockByUnit()),
            ],
        ]);
    }

    public function recentCustomers(Request $request): JsonResponse
    {
        return $this->records($request->user()->can('customers.view'), fn () => Customer::query()
            ->latest('id')
            ->limit(5)
            ->get(['id', 'customer_id', 'name', 'mobile_number']));
    }

    public function recentOrders(Request $request): JsonResponse
    {
        return $this->records($request->user()->can('viewAny', Order::class), fn () => Order::query()
            ->latest('id')
            ->limit(5)
            ->get(['id', 'order_number', 'order_date', 'status', 'total_amount']));
    }

    public function lowStock(Request $request): JsonResponse
    {
        return $this->records($request->user()->can('inventory.view'), fn () => InventoryItem::query()
            ->lowStock()
            ->orderBy('available_quantity')
            ->limit(10)
            ->get(['id', 'name', 'item_code', 'unit', 'available_quantity', 'minimum_stock']));
    }

    /** Cancelled orders are left out of every total. */
    private function liveOrders(): Builder
    {
        return Order::query()->where('status', '!=', Order::CANCELLED);
    }

    /** Metres and pieces cannot be added together, so each unit has its own total. */
    private function stockByUnit(): string
    {
        $totals = InventoryItem::query()
            ->where('is_active', true)
            ->groupBy('unit')
            ->orderBy('unit')
            ->selectRaw('unit, sum(available_quantity) as total')
            ->pluck('total', 'unit');

        return $totals->map(fn ($total, $unit) => Quantity::display($total).' '.$unit)->implode(', ') ?: '0';
    }

    private function metric(int|string $value): array
    {
        return ['available' => true, 'value' => $value];
    }

    /** A list the admin may not be allowed to see. */
    private function records(bool $allowed, callable $load): JsonResponse
    {
        return response()->json(['data' => $allowed
            ? ['available' => true, 'records' => $load()]
            : ['available' => false, 'records' => [], 'reason' => 'You do not have permission to view this.'],
        ]);
    }
}
