<?php

namespace App\Http\Requests;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => [
                $role ? 'sometimes' : 'required', 'string', 'max:50',
                Rule::unique('roles', 'name')->ignore($role?->id),
            ],
            'permissions' => ['present', 'array'],
            'permissions.*' => [Rule::in(Permissions::ASSIGNABLE)],
        ];
    }
}
