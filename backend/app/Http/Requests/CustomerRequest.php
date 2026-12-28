<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Support\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Create and update. Duplicate mobiles are reported by CustomerService as a 409. */
class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer
            ? Gate::allows('update', $customer)
            : Gate::allows('create', Customer::class);
    }

    protected function prepareForValidation(): void
    {
        foreach (['mobile_number', 'alternate_mobile_number'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $this->merge([$field => MobileNumber::normalize($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        $presence = $this->route('customer') ? 'sometimes' : 'required';
        $mobile = 'regex:'.MobileNumber::PATTERN;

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
        return [
            'mobile_number.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'alternate_mobile_number.regex' => 'Enter a valid 10-digit Indian mobile number.',
        ];
    }
}
