<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\RespondsWithOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    use RespondsWithOrder;

    public function __construct(private readonly PaymentService $payments) {}

    public function store(PaymentRequest $request, Order $order): OrderResource
    {
        return $this->orderResponse($this->payments->record($order, $request->validated()));
    }

    public function void(Request $request, Order $order, Payment $payment): OrderResource
    {
        Gate::authorize('void', $order);

        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->orderResponse($this->payments->void($order, $payment, $data['reason'], $request->user()));
    }
}
