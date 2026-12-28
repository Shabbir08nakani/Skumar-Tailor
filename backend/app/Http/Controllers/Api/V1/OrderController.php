<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\RespondsWithOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\OrderListRequest;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Group;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    use RespondsWithOrder;

    public function __construct(private readonly OrderService $orders) {}

    public function index(OrderListRequest $request): AnonymousResourceCollection
    {
        return $this->list($request, Order::query());
    }

    public function forCustomer(OrderListRequest $request, Customer $customer): AnonymousResourceCollection
    {
        return $this->list($request, Order::query()->whereBelongsTo($customer));
    }

    public function forGroup(OrderListRequest $request, Group $group): AnonymousResourceCollection
    {
        Gate::authorize('view', $group);

        return $this->list($request, Order::query()->whereBelongsTo($group));
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return $this->orderResponse($order);
    }

    public function store(OrderRequest $request): OrderResource
    {
        return $this->orderResponse($this->orders->create($request->validated()));
    }

    public function update(OrderRequest $request, Order $order): OrderResource
    {
        return $this->orderResponse($this->orders->update($order, $request->validated()));
    }

    public function stage(Request $request, Order $order): OrderResource
    {
        Gate::authorize('update', $order);
        $data = $request->validate(['stage' => ['required', Rule::in([Order::RECEIVED, Order::CUTTING, Order::STITCHING])]]);

        return $this->orderResponse($this->orders->moveStage($order, $data['stage']));
    }

    public function complete(Order $order): OrderResource
    {
        Gate::authorize('update', $order);

        return $this->orderResponse($this->orders->complete($order));
    }

    public function deliver(Request $request, Order $order): OrderResource
    {
        Gate::authorize('update', $order);

        return $this->orderResponse($this->orders->deliver($order, $request->user()));
    }

    public function cancel(CancelOrderRequest $request, Order $order): OrderResource
    {
        return $this->orderResponse($this->orders->cancel($order, $request->validated(), $request->user()));
    }

    private function list(OrderListRequest $request, Builder $query): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Order::class);

        return OrderResource::collection(
            $query
                ->with('customer')
                ->withSum('items', 'quantity')
                ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
                ->when($request->validated('payment_status'), fn ($query, $status) => $query->where('payment_status', $status))
                ->listed($request, 'order_date')
        );
    }
}
