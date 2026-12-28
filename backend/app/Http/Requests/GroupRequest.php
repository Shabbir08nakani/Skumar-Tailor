<?php

namespace App\Http\Requests;

use App\Models\Group;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');

        return $group ? Gate::allows('update', $group) : Gate::allows('create', Group::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('contact_number'))) {
            $this->merge(['contact_number' => PhoneNumber::normalize($this->input('contact_number'))]);
        }

        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $presence = $this->route('group') ? 'sometimes' : 'required';

        return [
            'name' => [$presence, 'required', 'string', 'max:255'],
            'code' => [$presence, 'required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('groups', 'code')->ignore($this->route('group'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'regex:'.PhoneNumber::PATTERN],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Use only letters, numbers, dashes and underscores.',
            'code.unique' => 'Another group already uses this code.',
            'contact_number.regex' => 'Enter a 10-digit mobile number, or a landline with its STD code.',
        ];
    }
}
