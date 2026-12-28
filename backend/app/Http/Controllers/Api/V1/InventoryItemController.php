<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventoryItemRequest;
use App\Http\Requests\InventoryListRequest;
use App\Http\Requests\ListRequest;
use App\Http\Requests\StockMovementRequest;
use App\Http\Resources\InventoryItemResource;
use App\Http\Resources\InventoryMovementResource;
use App\Models\InventoryItem;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class InventoryItemController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(InventoryListRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', InventoryItem::class);

        return InventoryItemResource::collection(
            InventoryItem::query()
                ->with('category')
                ->status($request->validated('status'))
                ->when($request->validated('category_id'), fn ($query, $id) => $query->where('category_id', $id))
                ->when($request->boolean('low_stock'), fn ($query) => $query->lowStock())
                ->listed($request)
        );
    }

    public function show(InventoryItem $item): InventoryItemResource
    {
        Gate::authorize('view', $item);

        return $this->resource($item);
    }

    public function store(InventoryItemRequest $request): InventoryItemResource
    {
        $data = $request->validated();

        $item = DB::transaction(function () use ($data, $request): InventoryItem {
            $item = InventoryItem::create($data);

            if ((float) ($data['opening_quantity'] ?? 0) > 0) {
                $this->stock->move($item, 'in', [
                    'quantity' => $data['opening_quantity'],
                    'moved_on' => now('Asia/Kolkata')->toDateString(),
                    'reason' => 'Opening stock',
                ], $request->user());
            }

            return $item;
        });

        return $this->resource($item->refresh());
    }

    public function update(InventoryItemRequest $request, InventoryItem $item): InventoryItemResource
    {
        $item->assertActive('Reactivate this item before making changes.');
        $item->update($request->validated());

        return $this->resource($item);
    }

    /** DELETE deactivates. The item and its history are kept. */
    public function destroy(Request $request, InventoryItem $item): InventoryItemResource
    {
        Gate::authorize('delete', $item);

        return $this->resource($item->setActive(false, $request->user()));
    }

    public function reactivate(Request $request, InventoryItem $item): InventoryItemResource
    {
        Gate::authorize('delete', $item);

        return $this->resource($item->setActive(true, $request->user()));
    }

    public function move(StockMovementRequest $request, InventoryItem $item): InventoryMovementResource
    {
        $data = collect($request->validated())->except('direction')->all();

        return new InventoryMovementResource(
            $this->stock->move($item, $request->movementType(), $data, $request->user())->load('recorder')
        );
    }

    public function movements(ListRequest $request, InventoryItem $item): AnonymousResourceCollection
    {
        Gate::authorize('view', $item);

        return InventoryMovementResource::collection(
            $item->movements()->with('recorder')->latest('id')->paginate($request->perPage())
        );
    }

    private function resource(InventoryItem $item): InventoryItemResource
    {
        return new InventoryItemResource($item->load('category'));
    }
}
