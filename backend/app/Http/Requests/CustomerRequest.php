<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesMobiles;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Create and update. Duplicate mobiles are reported by CustomerService as a 409. */
class CustomerRequest extends FormRequest
{
    use NormalizesMobiles;

    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer
            ? Gate::allows('update', $customer)
            : Gate::allows('create', Customer::class);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeMobiles('mobile_number', 'alternate_mobile_number');
    }

    public function rules(): array
    {
        $presence = $this->route('customer') ? 'sometimes' : 'required';
        $mobile = $this->mobileRule();

        return [
            'name' => [$presence, 'required', 'string', 'max:255'],
            'mobile_number' => [$presence, 'required', 'string', $mobile],
            'alternate_mobile_number' => ['nullable', 'string', $mobile, 'different:mobile_number'],
            'address' => [$presence, 'required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return $this->mobileMessages('mobile_number', 'alternate_mobile_number');
    }
}
