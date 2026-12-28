<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPayments;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    use ValidatesPayments;

    public function authorize(): bool
    {
        // Returning money is part of cancelling, so it needs the same permission.
        $ability = $this->input('type') === Payment::REFUND ? 'cancel' : 'update';

        return Gate::allows($ability, $this->route('order'));
    }

    public function rules(): array
    {
        $today = now('Asia/Kolkata')->toDateString();

        return [
            'type' => ['required', Rule::in([...Payment::RECEIVING_TYPES, Payment::REFUND])],
            'paid_on' => ['required', 'date_format:Y-m-d', "before_or_equal:$today"],
            ...$this->paymentRules(),
        ];
    }
}
