<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPayments;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** If money was taken, the admin has to say whether it was returned. */
class CancelOrderRequest extends FormRequest
{
    use ValidatesPayments;

    public function authorize(): bool
    {
        return Gate::allows('cancel', $this->route('order'));
    }

    public function rules(): array
    {
        $paid = Money::paise($this->route('order')->paid_amount) > 0;

        return [
            'cancelled_by_party' => ['required', 'in:client,shop'],
            'reason' => ['required', 'string', 'max:500'],
            'money_returned' => [$paid ? 'required' : 'exclude', 'boolean'],
            'refund' => ['exclude_unless:money_returned,true', 'required', 'array'],
            ...collect($this->paymentRules('refund.'))
                ->map(fn (array $rules) => ['exclude_unless:money_returned,true', ...$rules])
                ->all(),
        ];
    }

    public function attributes(): array
    {
        return ['refund.amount' => 'returned amount', 'refund.method' => 'method'];
    }
}
