<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** An admin's own details. Role and status are deliberately not accepted here. */
class ProfileRequest extends FormRequest
{
    use NormalizesPhone;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhone('phone');
    }

    public function rules(): array
    {
        // The email signs the admin in, so changing it needs the password.
        $emailChanges = $this->input('email') !== $this->user()->email;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user())],
            'phone' => $this->phoneRules(),
            'current_password' => $emailChanges ? ['required', 'string', 'current_password:web'] : ['exclude'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a 10-digit mobile number, or a landline with its STD code.',
            'current_password.required' => 'Enter your password to change the email.',
        ];
    }
}
