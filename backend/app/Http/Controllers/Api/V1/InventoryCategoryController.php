<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InventoryCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', InventoryItem::class);

        return response()->json(['data' => InventoryCategory::orderBy('name')->get(['id', 'name'])]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', InventoryItem::class);

        $data = $request->validate(['name' => ['required', 'string', 'max:60', 'unique:inventory_categories,name']]);

        return response()->json(['data' => InventoryCategory::create($data)->only(['id', 'name'])], 201);
    }
}
