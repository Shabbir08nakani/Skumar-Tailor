<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\RespondsWithOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderClothRequest;
use App\Http\Resources\OrderResource;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemCloth;
use Illuminate\Support\Facades\Gate;

/** Allowed at any stage of an order, including after delivery. Stock does not change. */
class OrderClothController extends Controller
{
    use RespondsWithOrder;

    public function store(OrderClothRequest $request, Order $order, OrderItem $item): OrderResource
    {
        $data = $request->validated();
        InventoryItem::findOrFail($data['inventory_item_id'])->assertActive('This item is deactivated.');
        abort_if($item->cloths()->where('inventory_item_id', $data['inventory_item_id'])->exists(), 409, 'That cloth is already on this item.');

        $item->cloths()->create($data);
        AuditLog::record('order.cloth_added', $order->id, ['item_id' => $item->id, ...$data]);

        return $this->orderResponse($order);
    }

    public function destroy(Order $order, OrderItem $item, OrderItemCloth $cloth): OrderResource
    {
        Gate::authorize('update', $order);
        $cloth->delete();
        AuditLog::record('order.cloth_removed', $order->id, $cloth->only(['order_item_id', 'inventory_item_id', 'quantity']));

        return $this->orderResponse($order);
    }
}
