<?php

namespace App\Services;

use App\Models\Order;
use Closure;
use Illuminate\Support\Facades\DB;

/** Runs a change with the order row locked, so two admins cannot overwrite each other. */
class OrderLock
{
    public function run(Order $order, Closure $change): Order
    {
        return DB::transaction(function () use ($order, $change): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $change($locked);

            return $locked;
        });
    }
}
