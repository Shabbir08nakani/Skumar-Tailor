<?php

namespace App\Http\Resources;

use App\Models\MeasurementRecordVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MeasurementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'measured_on' => $this->measured_on->toDateString(),
            'title' => $this->title,
            'notes' => $this->notes,
            'is_used' => $this->used_at !== null,
            'updated_at' => $this->updated_at,
            'customer' => $this->whenLoaded('customer', fn () => $this->customer->only(['id', 'customer_id', 'name', 'is_active'])),
            'values' => $this->whenLoaded('values', fn () => (object) $this->values->pluck('value', 'measurement_field_id')->all()),
            'history' => $this->whenLoaded('versions', fn () => $this->versions->map(fn (MeasurementRecordVersion $version) => [
                'id' => $version->id,
                'changed_at' => $version->created_at,
                'changed_by' => $version->editor?->name,
                ...$version->snapshot,
            ])),
        ];
    }
}
