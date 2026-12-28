<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeasurementFieldResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->only(['id', 'category', 'code', 'label', 'data_type', 'unit', 'is_required', 'is_active', 'sort_order', 'suggestions']);
    }
}
