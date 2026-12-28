<?php

namespace App\Http\Requests;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    /** Taking an order means picking a customer and their measurements. */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $chosen = (array) $this->input('permissions', []);

            if (! array_intersect(['orders.create', 'orders.update'], $chosen)) {
                return;
            }

            $missing = array_diff(['orders.view', 'customers.view', 'measurements.view'], $chosen);

            if ($missing) {
                $validator->errors()->add('permissions', 'Creating or editing orders also needs: '.implode(', ', $missing).'.');
            }
        }];
    }
}
