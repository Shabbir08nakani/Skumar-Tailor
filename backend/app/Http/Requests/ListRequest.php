<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'string', 'max:50'],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:active,inactive'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
        ];
    }

    public function perPage(): int
    {
        return max(5, min((int) $this->validated('per_page', 15), 100));
    }
}
