<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'group_id' => $this->group_id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'contact_person' => $this->contact_person,
            'contact_number' => $this->contact_number,
            'address' => $this->address,
            'is_active' => $this->is_active,
            'customers_count' => $this->whenCounted('customers'),
            'created_at' => $this->created_at,
        ];
    }
}
