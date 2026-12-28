<?php

namespace App\Http\Resources;

use App\Support\Quantity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_code' => $this->item_code,
            'name' => $this->name,
            'category' => $this->whenLoaded('category', fn () => $this->category->only(['id', 'name'])),
            'unit' => $this->unit,
            'available_quantity' => Quantity::display($this->available_quantity),
            'minimum_stock' => Quantity::display($this->minimum_stock),
            'is_low' => Quantity::units($this->available_quantity) <= Quantity::units($this->minimum_stock),
            'description' => $this->description,
            'is_active' => $this->is_active,
        ];
    }
}
