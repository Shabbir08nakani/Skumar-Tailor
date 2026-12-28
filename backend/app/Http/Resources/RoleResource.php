<?php

namespace App\Http\Resources;

use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'permissions' => $this->permissions->pluck('name')->values(),
            'is_editable' => $this->name !== Permissions::SUPER_ADMIN,
            'is_renamable' => ! in_array($this->name, [Permissions::SUPER_ADMIN, Permissions::STAFF], true),
        ];
    }
}
