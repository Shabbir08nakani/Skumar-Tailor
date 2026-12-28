<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MeasurementRequest;
use App\Http\Resources\MeasurementResource;
use App\Models\Customer;
use App\Models\MeasurementRecord;
use App\Services\MeasurementService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class MeasurementController extends Controller
{
    public function __construct(private readonly MeasurementService $measurements) {}

    public function index(ListRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', MeasurementRecord::class);

        return MeasurementResource::collection(
            MeasurementRecord::query()->with('customer')->listed($request, 'measured_on')
        );
    }

    public function forCustomer(ListRequest $request, Customer $customer): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', MeasurementRecord::class);

        return MeasurementResource::collection(
            MeasurementRecord::query()
                ->whereBelongsTo($customer)
                ->with($request->boolean('with_values') ? ['customer', 'values'] : ['customer'])
                ->listed($request, 'measured_on')
        );
    }

    public function show(MeasurementRecord $measurement): MeasurementResource
    {
        Gate::authorize('view', $measurement);

        return $this->resource($measurement);
    }

    public function store(MeasurementRequest $request, Customer $customer): MeasurementResource
    {
        return $this->resource($this->measurements->create($customer, $request->validated()));
    }

    public function update(MeasurementRequest $request, MeasurementRecord $measurement): MeasurementResource
    {
        return $this->resource($this->measurements->update(
            $measurement,
            $request->validated(),
            $request->boolean('confirm_used'),
            $request->user(),
        ));
    }

    private function resource(MeasurementRecord $record): MeasurementResource
    {
        return new MeasurementResource($record->load(['customer', 'values', 'versions.editor']));
    }
}
