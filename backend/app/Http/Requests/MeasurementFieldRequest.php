<?php

namespace App\Http\Requests;

use App\Models\MeasurementField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MeasurementFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('measurement_fields.manage');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('category'))) {
            $this->merge(['category' => Str::lower(trim($this->input('category')))]);
        }

        // The code is built once, from the first name given.
        if (! $this->route('field')) {
            $this->merge(['code' => Str::slug($this->input('category').' '.$this->input('label'), '_')]);
        }
    }

    public function rules(): array
    {
        $field = $this->route('field');
        $presence = $field ? 'sometimes' : 'required';
        // Saved values would change meaning if the type or unit changed.
        $locked = $field?->values()->exists();

        return [
            'category' => [$presence, 'required', 'string', 'max:40'],
            'label' => [$presence, 'required', 'string', 'max:80'],
            'code' => $field ? ['prohibited'] : ['required', 'max:60', Rule::unique('measurement_fields', 'code')],
            'data_type' => [$presence, 'required', Rule::in($locked ? [$field->data_type] : MeasurementField::TYPES)],
            'unit' => $locked ? ['nullable', Rule::in([$field->unit])] : ['nullable', 'string', 'max:20'],
            'is_required' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'This garment already has a field with that name.',
            'data_type.in' => $this->route('field') ? 'The type cannot change once the field has saved values.' : 'Choose a valid type.',
            'unit.in' => 'The unit cannot change once the field has saved values.',
        ];
    }
}
