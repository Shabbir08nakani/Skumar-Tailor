<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MeasurementFieldRequest;
use App\Http\Resources\MeasurementFieldResource;
use App\Models\MeasurementField;
use App\Models\MeasurementRecord;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Fields are switched off rather than deleted, because records refer to them. */
class MeasurementFieldController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', MeasurementRecord::class);

        return MeasurementFieldResource::collection(MeasurementField::query()->ordered()->get());
    }

    public function store(MeasurementFieldRequest $request): MeasurementFieldResource
    {
        $data = $request->validated();
        $data['sort_order'] ??= MeasurementField::where('category', $data['category'])->max('sort_order') + 1;

        return new MeasurementFieldResource(MeasurementField::create($data));
    }

    public function update(MeasurementFieldRequest $request, MeasurementField $field): MeasurementFieldResource
    {
        $field->update($request->validated());

        return new MeasurementFieldResource($field);
    }
}
