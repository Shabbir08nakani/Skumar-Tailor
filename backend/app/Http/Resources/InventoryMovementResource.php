<?php

namespace App\Http\Resources;

use App\Support\Quantity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'quantity' => Quantity::display($this->quantity),
            'balance_after' => Quantity::display($this->balance_after),
            'moved_on' => $this->moved_on->toDateString(),
            'reason' => $this->reason,
            'reference' => $this->reference,
            'corrects_movement_id' => $this->corrects_movement_id,
            'recorded_by' => $this->recorder?->name,
        ];
    }
}
