<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Http\Resources\OrderResource;
use App\Models\Order;

trait RespondsWithOrder
{
    protected function orderResponse(Order $order): OrderResource
    {
        return new OrderResource($order->load(['customer', 'group', 'items.measurements', 'items.cloths.cloth', 'payments.recorder', 'stageChanges.user']));
    }
}
